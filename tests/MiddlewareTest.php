<?php

declare(strict_types=1);

namespace VPNDetection\Laravel\Tests;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;
use VPNDetection\Client;
use VPNDetection\Laravel\Selectors;
use VPNDetection\Laravel\VPNDetectionMiddleware;
use VPNDetection\Middleware\Core;
use VPNDetection\Middleware\Lookup;
use VPNDetection\Middleware\Options as MwOptions;
use VPNDetection\Options;

/**
 * The middleware, driven with real Laravel requests, plus the shared corpus.
 *
 * A request from 127.0.0.1 is a bogon and is answered locally without a request.
 * Anything that needs a served answer therefore has to arrive wearing a public
 * address, through a selector.
 */
final class MiddlewareTest extends TestCase
{
    private const PUBLIC_IP = '45.83.91.1';

    /** @return array<string, mixed> */
    private static function corpus(): array
    {
        /** @var array<string, mixed> $data */
        $data = json_decode(
            (string) file_get_contents(__DIR__ . '/../testdata/testdata.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
        return $data['middleware'];
    }

    private static function toIdiom(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        if (array_is_list($value)) {
            return array_map([self::class, 'toIdiom'], $value);
        }
        $out = [];
        foreach ($value as $key => $entry) {
            $out[lcfirst(str_replace('_', '', ucwords((string) $key, '_')))] = self::toIdiom($entry);
        }
        return $out;
    }

    /** @param array<string, mixed> $body */
    private static function serving(array $body, int $status = 200): Stub
    {
        $ip = $body['ip'] ?? self::PUBLIC_IP;
        return new Stub(Stub::lookups([$ip => ['status' => $status, 'body' => $body]]));
    }

    private static function client(Stub $stub): Client
    {
        return new Client(new Options(cache: false, retries: 0, httpClient: $stub->client));
    }

    private static function request(array $headers = [], string $ip = '127.0.0.1'): Request
    {
        $server = ['REMOTE_ADDR' => $ip];
        foreach ($headers as $name => $value) {
            $server['HTTP_' . strtoupper(str_replace('-', '_', $name))] = $value;
        }
        return Request::create('/', 'GET', server: $server);
    }

    private static function middleware(MwOptions $options, mixed $onBlocked = null): VPNDetectionMiddleware
    {
        return new VPNDetectionMiddleware(
            new Core($options, Selectors::default()),
            $onBlocked ?? [VPNDetectionMiddleware::class, 'refuse'],
        );
    }

    private static function pass(VPNDetectionMiddleware $middleware, Request $request): Response
    {
        return $middleware->handle($request, static fn (Request $r): Response => new Response('ok'));
    }

    public function testEnrichesTheRequestAndLeavesTheDecisionToTheApp(): void
    {
        $stub = self::serving(['ip' => self::PUBLIC_IP, 'is_vpn' => true]);
        $middleware = self::middleware(new MwOptions(
            client: self::client($stub),
            ipSelector: fn (Request $r): string => self::PUBLIC_IP,
        ));
        $request = self::request();
        $response = self::pass($middleware, $request);

        self::assertSame(200, $response->getStatusCode());
        $lookup = VPNDetectionMiddleware::lookup($request);
        self::assertInstanceOf(Lookup::class, $lookup);
        self::assertTrue($lookup->result?->isVpn);
        self::assertSame(self::PUBLIC_IP, $lookup->ip);
    }

    public function testBlocksWhenTheConditionMatchesAndTheRouteNeverRuns(): void
    {
        $stub = self::serving(['ip' => self::PUBLIC_IP, 'is_vpn' => true]);
        $middleware = self::middleware(new MwOptions(
            client: self::client($stub),
            ipSelector: fn (Request $r): string => self::PUBLIC_IP,
            blockCondition: ['isVpn' => true],
        ));
        $reached = false;
        $response = $middleware->handle(self::request(), function (Request $r) use (&$reached): Response {
            $reached = true;
            return new Response('ok');
        });
        self::assertSame(403, $response->getStatusCode());
        self::assertFalse($reached, 'the route answered a blocked request');
    }

    public function testOnBlockedReplacesTheRefusal(): void
    {
        $stub = self::serving([
            'ip' => self::PUBLIC_IP, 'is_vpn' => true, 'vpn' => ['provider' => 'nordvpn'],
        ]);
        $middleware = self::middleware(
            new MwOptions(
                client: self::client($stub),
                ipSelector: fn (Request $r): string => self::PUBLIC_IP,
                blockCondition: ['isVpn' => true],
            ),
            fn (Request $r, Lookup $l): Response => new JsonResponse(
                ['why' => $l->result->vpn->provider],
                451
            ),
        );
        $response = self::pass($middleware, self::request());
        self::assertSame(451, $response->getStatusCode());
        self::assertSame('{"why":"nordvpn"}', $response->getContent());
    }

    public function testAConditionReachesTheEvidenceFields(): void
    {
        $nord = self::serving([
            'ip' => self::PUBLIC_IP, 'is_vpn' => true, 'vpn' => ['provider' => 'nordvpn'],
        ]);
        $mismatch = self::middleware(new MwOptions(
            client: self::client($nord),
            ipSelector: fn (Request $r): string => self::PUBLIC_IP,
            blockCondition: ['vpn' => ['provider' => 'mullvad']],
        ));
        self::assertSame(200, self::pass($mismatch, self::request())->getStatusCode());

        $mullvad = self::serving([
            'ip' => self::PUBLIC_IP, 'is_vpn' => true, 'vpn' => ['provider' => 'MULLVAD'],
        ]);
        $match = self::middleware(new MwOptions(
            client: self::client($mullvad),
            ipSelector: fn (Request $r): string => self::PUBLIC_IP,
            blockCondition: ['vpn' => ['provider' => 'mullvad']],
        ));
        self::assertSame(403, self::pass($match, self::request())->getStatusCode());
    }

    public function testSkipLeavesTheRequestUntouched(): void
    {
        $stub = self::serving(['ip' => self::PUBLIC_IP, 'is_vpn' => true]);
        $middleware = self::middleware(new MwOptions(
            client: self::client($stub),
            ipSelector: fn (Request $r): string => self::PUBLIC_IP,
            blockCondition: ['isVpn' => true],
            skip: fn (Request $r): bool => $r->path() === '/',
        ));
        $request = self::request();
        self::assertSame(200, self::pass($middleware, $request)->getStatusCode());
        self::assertNull(VPNDetectionMiddleware::lookup($request));
        self::assertSame([], $stub->calls);
    }

    public function testAFailingLookupLetsTheVisitorThrough(): void
    {
        $failing = self::client(self::serving(['ip' => self::PUBLIC_IP, 'rc' => 'boom'], 500));
        $middleware = self::middleware(new MwOptions(
            client: $failing,
            ipSelector: fn (Request $r): string => self::PUBLIC_IP,
            blockCondition: ['isVpn' => true],
        ));
        $request = self::request();
        self::assertSame(200, self::pass($middleware, $request)->getStatusCode());
        self::assertNotNull(VPNDetectionMiddleware::lookup($request)?->error);
    }

    // The test that matters. Every other assertion here would pass whether or not the
    // selector is right, because a direct connection has nothing to confuse.
    public function testAForgedXForwardedForIsIgnoredByDefault(): void
    {
        $stub = self::serving(['ip' => self::PUBLIC_IP, 'is_vpn' => true]);
        $middleware = self::middleware(new MwOptions(client: self::client($stub)));
        $request = self::request(['X-Forwarded-For' => self::PUBLIC_IP]);
        self::pass($middleware, $request);

        self::assertSame('127.0.0.1', VPNDetectionMiddleware::lookup($request)?->ip);
        self::assertSame([], $stub->calls, 'a bogon is answered locally, so nothing was asked');

        $explicit = self::serving(['ip' => self::PUBLIC_IP, 'is_vpn' => true]);
        $viaSelector = self::middleware(new MwOptions(
            client: self::client($explicit),
            ipSelector: Selectors::xff(),
        ));
        $forged = self::request(['X-Forwarded-For' => self::PUBLIC_IP]);
        self::pass($viaSelector, $forged);
        self::assertSame(self::PUBLIC_IP, VPNDetectionMiddleware::lookup($forged)?->ip);
    }

    public function testAHeaderSelectorReadsTheEdgeThatWritesIt(): void
    {
        $stub = self::serving(['ip' => '45.83.91.9', 'is_vpn' => true]);
        $middleware = self::middleware(new MwOptions(
            client: self::client($stub),
            ipSelector: Selectors::header('CF-Connecting-IP'),
        ));
        $request = self::request(['CF-Connecting-IP' => '45.83.91.9']);
        self::pass($middleware, $request);
        self::assertSame('45.83.91.9', VPNDetectionMiddleware::lookup($request)?->ip);
    }

    // The corpus's `failedLookups`, through the middleware: the request goes on with nothing attached
    // (or is refused under failClosed), and the failure is said once a minute at its own level.
    public function testAFailedLookupIsSaidAtItsLevelOnceAMinute(): void
    {
        $failed = self::corpus()['failedLookups'];
        self::assertNotEmpty($failed['cases']);
        foreach ($failed['cases'] as $case) {
            foreach ([false, true] as $closed) {
                $why = "{$case['name']}, " . ($closed ? 'failClosed' : 'fail open');
                $errors = $warnings = [];
                $stub = new Stub(Stub::lookups([self::PUBLIC_IP => [
                    'status' => $case['status'], 'headers' => $case['headers'], 'body' => $case['body'],
                ]]));
                $middleware = self::middleware(new MwOptions(
                    client: self::client($stub),
                    blockCondition: self::toIdiom($failed['condition']),
                    failClosed: $closed,
                    onWarn: function (string $m) use (&$warnings): void {
                        $warnings[] = $m;
                    },
                    onError: function (string $m) use (&$errors): void {
                        $errors[] = $m;
                    },
                ));
                for ($i = 0; $i < 4; $i++) {
                    $request = self::request([], self::PUBLIC_IP);
                    self::assertSame($closed ? 403 : 200, self::pass($middleware, $request)->getStatusCode(), $why);
                    $found = VPNDetectionMiddleware::lookup($request);
                    self::assertNotNull($found?->error, $why);
                    self::assertNull($found->result, $why);
                }
                foreach (['error' => $errors, 'warn' => $warnings] as $level => $lines) {
                    $want = ($case['log']['level'] ?? null) === $level ? 1 : 0;
                    self::assertCount($want, $lines, "{$why}: {$level}");
                    foreach ($lines as $line) {
                        self::assertStringContainsString("a lookup raised {$case['log']['names']}", $line, $why);
                    }
                }
            }
        }
    }

    public function testALongAgentIsCutSoARefusedVisitorStaysRefused(): void
    {
        $long = self::corpus()['longAgent'];
        foreach ($long['agents'] as $agent) {
            $header = $agent['prefix'] . str_repeat($agent['repeat'], $agent['times']);
            $stub = self::serving(['ip' => $long['ip'], 'is_vpn' => true]);
            $middleware = self::middleware(new MwOptions(
                client: self::client($stub),
                blockCondition: self::toIdiom($long['condition']),
                allowBots: true,
                onMissingField: 'ignore',
            ));

            $response = self::pass($middleware, self::request(['User-Agent' => $header], $long['ip']));

            self::assertSame(403, $response->getStatusCode());
            self::assertCount($long['expect']['requests'], $stub->requests);
            parse_str($stub->requests[0]->getUri()->getQuery(), $query);
            self::assertSame(substr($header, 0, $agent['sentBytes']), $query['user_agent'] ?? null);
        }
    }

    public function testTheWarningNamesAZonedAddressWithoutItsZone(): void
    {
        $zoned = self::corpus()['bogonWarning']['zoned'];
        $warnings = [];
        $stub = new Stub();
        $middleware = self::middleware(new MwOptions(
            client: self::client($stub),
            ipSelector: Selectors::header('X-Client-IP'),
            onWarn: function (string $m) use (&$warnings): void {
                $warnings[] = $m;
            },
        ));

        self::pass($middleware, self::request(['X-Client-IP' => $zoned['ip']], self::PUBLIC_IP));

        self::assertCount(1, $warnings);
        self::assertStringContainsString("as {$zoned['names']}, which", $warnings[0]);
        self::assertStringNotContainsString('forged', $warnings[0]);
    }

    // `php artisan config:cache` writes the config with var_export() and requires it back, which a
    // closure cannot survive.
    public function testASelectorInTheConfigSurvivesConfigCache(): void
    {
        $config = ['header' => Selectors::header('CF-Connecting-IP'), 'xff' => Selectors::xff(1)];
        $request = self::request([
            'CF-Connecting-IP' => self::PUBLIC_IP,
            'X-Forwarded-For' => '203.0.113.9, 150.172.238.178',
        ], '146.70.116.130');
        $want = ['header' => self::PUBLIC_IP, 'xff' => '150.172.238.178'];

        $file = (string) tempnam(sys_get_temp_dir(), 'config');
        file_put_contents($file, '<?php return ' . var_export($config, true) . ';' . PHP_EOL);
        try {
            $cached = require $file;
        } finally {
            unlink($file);
        }

        foreach ($want as $name => $ip) {
            self::assertSame($ip, $config[$name]($request), "{$name}, as configured");
            self::assertSame($ip, $cached[$name]($request), "{$name}, from the cache");
        }
    }

    public function testCorpusConditions(): void
    {
        // Decoded with objects too, so a detail served as `{}` is not sent as `[]`.
        $wire = json_decode(
            (string) file_get_contents(__DIR__ . '/../testdata/testdata.json'),
            false,
            512,
            JSON_THROW_ON_ERROR
        )->middleware->conditions;
        foreach (self::corpus()['conditions'] as $i => $case) {
            $why = "{$case['name']}: {$case['why']}";
            $ip = $case['bogon'] ?? $case['body']['ip'];
            $stub = self::serving(isset($case['body']) ? (array) $wire[$i]->body : ['ip' => $ip]);
            $warnings = [];
            $middleware = self::middleware(new MwOptions(
                client: self::client($stub),
                ipSelector: fn (Request $r) => $ip,
                blockCondition: self::toIdiom($case['condition']),
                onWarn: function (string $m) use (&$warnings): void {
                    $warnings[] = $m;
                },
            ));
            $response = self::pass($middleware, self::request());
            self::assertSame($case['expect']['blocked'] ? 403 : 200, $response->getStatusCode(), $why);

            $reported = array_values(array_filter(
                $warnings,
                static fn (string $m): bool => str_contains($m, 'does not include')
            ));
            self::assertCount($case['expect']['missing'] === [] ? 0 : 1, $reported, $why);
        }
    }

    /**
     * The free plan leaves out the AS's `type` and `isBot`: a condition on either is warned about by its
     * path and never blocks, while the same condition on an answer that serves it blocks.
     */
    public function testAMemberAKeylessAnswerLeavesOutIsReportedAndNeverBlocks(): void
    {
        $asn = [
            'asn' => 9009, 'name' => 'M247 Europe SRL', 'domain' => 'm247global.com',
            'prefix' => '146.70.116.0/24', 'country' => 'US', 'rpki_status' => 'valid',
        ];
        $free = ['ip' => self::PUBLIC_IP, 'is_vpn' => false, 'asn' => $asn];
        $paid = ['ip' => self::PUBLIC_IP, 'is_vpn' => false, 'is_bot' => true, 'asn' => [...$asn, 'type' => 'hosting']];
        $cases = [
            'asn.type' => [['asn' => ['type' => ['hosting', 'business']]], 'blockCondition names asn.type,'],
            "asn.type ''" => [['asn' => ['type' => ['', 'hosting']]], 'blockCondition names asn.type,'],
            'isBot' => [['isBot' => true], 'blockCondition names isBot,'],
        ];
        foreach ($cases as $name => [$condition, $message]) {
            foreach ([[$free, 200, 1], [$paid, 403, 0]] as [$body, $status, $warned]) {
                $warnings = [];
                $middleware = self::middleware(new MwOptions(
                    client: self::client(self::serving($body)),
                    ipSelector: fn (Request $r) => self::PUBLIC_IP,
                    blockCondition: $condition,
                    onWarn: function (string $m) use (&$warnings): void {
                        $warnings[] = $m;
                    },
                ));
                $why = $name . (isset($body['is_bot']) ? ' on an answer that serves it' : ' on the free plan');
                self::assertSame($status, self::pass($middleware, self::request())->getStatusCode(), $why);
                self::assertCount($warned, $warnings, $why);
                if ($warned > 0) {
                    self::assertStringContainsString($message, $warnings[0], $why);
                }
            }
        }
    }

    /**
     * An answer that leaves out `is_vpn` (it reads null): a condition on `isVpn` is warned about and
     * never blocks, while the same condition on an answer that serves it blocks.
     */
    public function testAnIsVpnTheAnswerLeavesOutIsReportedAndNeverBlocks(): void
    {
        $basics = ['ip' => self::PUBLIC_IP, 'is_relay' => false, 'is_tor' => false];
        $served = ['ip' => self::PUBLIC_IP, 'is_vpn' => true];
        foreach ([[$basics, 200, 1], [$served, 403, 0]] as [$body, $status, $warned]) {
            $warnings = [];
            $middleware = self::middleware(new MwOptions(
                client: self::client(self::serving($body)),
                ipSelector: fn (Request $r) => self::PUBLIC_IP,
                blockCondition: ['isVpn' => true],
                onWarn: function (string $m) use (&$warnings): void {
                    $warnings[] = $m;
                },
            ));
            $why = isset($body['is_vpn']) ? 'on an answer that serves it' : 'on an answer that leaves it out';
            self::assertSame($status, self::pass($middleware, self::request())->getStatusCode(), $why);
            self::assertCount($warned, $warnings, $why);
            if ($warned > 0) {
                self::assertStringContainsString('blockCondition names isVpn,', $warnings[0], $why);
            }
        }
    }

    /**
     * A capped lookup is a failed lookup: the request passes with nothing attached and no condition
     * evaluated (one on a member the basics lack would throw under `on_missing_field` throw),
     * `fail_closed` refuses it, and an error-level message naming quota_exceeded goes out once however
     * many requests are capped. An uncapped request logs nothing.
     */
    public function testACappedLookupIsAFailedLookupLoggedAtErrorLevel(): void
    {
        $case = self::corpus()['capped'];
        $capped = (array) json_decode(
            (string) file_get_contents(__DIR__ . '/../testdata/testdata.json'),
            false,
            512,
            JSON_THROW_ON_ERROR
        )->middleware->capped->body;

        foreach ([false, true] as $failClosed) {
            $logged = [];
            $stub = self::serving($capped);
            $middleware = self::middleware(new MwOptions(
                client: new Client(new Options(cache: false, retries: 3, httpClient: $stub->client)),
                ipSelector: fn (Request $r): string => $capped['ip'],
                blockCondition: self::toIdiom($case['condition']),
                failClosed: $failClosed,
                onMissingField: 'throw',
                onError: function (string $m) use (&$logged): void {
                    $logged[] = $m;
                },
            ));
            $why = $failClosed ? 'fail_closed' : 'fail open';

            foreach ([1, 2, 3] as $n) {
                $request = self::request();
                $response = self::pass($middleware, $request);
                $lookup = VPNDetectionMiddleware::lookup($request);

                self::assertSame($failClosed ? 403 : 200, $response->getStatusCode(), "{$why}: request {$n}");
                self::assertNull($lookup?->result, "{$why}: nothing is attached");
                self::assertSame('quota_exceeded', $lookup?->error?->kind->value, $why);
                self::assertTrue($lookup?->error?->result?->capReached, "{$why}: the error carries the basics");
            }
            self::assertCount(3, $stub->calls, "{$why}: a capped answer is never retried");
            self::assertCount(1, $logged, "{$why}: one message however many requests are capped");
            self::assertStringContainsString($case['expect']['log']['names'], $logged[0], $why);
        }

        $logged = [];
        $uncapped = self::middleware(new MwOptions(
            client: self::client(self::serving(['ip' => self::PUBLIC_IP, 'is_vpn' => false, 'cap_reached' => false])),
            ipSelector: fn (Request $r): string => self::PUBLIC_IP,
            blockCondition: ['isVpn' => true],
            onError: function (string $m) use (&$logged): void {
                $logged[] = $m;
            },
        ));
        self::assertSame(200, self::pass($uncapped, self::request())->getStatusCode());
        self::assertSame([], $logged, 'an uncapped request logs nothing');
    }

    /**
     * A key past its quota is refused with a `429` `quota_exceeded`, no `Retry-After` and no answer to
     * carry: a failed lookup like a capped one. The request passes with nothing attached and no
     * condition evaluated, `fail_closed` refuses it, and an error-level message naming quota_exceeded
     * goes out once however many requests are refused. Any other failure logs nothing.
     */
    public function testASpentQuotaIsAFailedLookupLoggedAtErrorLevel(): void
    {
        $case = self::corpus()['quotaSpent'];
        self::assertSame(429, $case['status']);
        self::assertSame([], $case['headers'], 'a spent quota carries no Retry-After');
        $ip = '146.70.116.130';

        foreach ([false, true] as $failClosed) {
            $logged = [];
            $stub = new Stub(Stub::lookups([$ip => [
                'status' => $case['status'], 'headers' => $case['headers'], 'body' => $case['body'],
            ]]));
            $middleware = self::middleware(new MwOptions(
                client: new Client(new Options(cache: false, retries: 3, httpClient: $stub->client)),
                ipSelector: fn (Request $r): string => $ip,
                blockCondition: self::toIdiom($case['condition']),
                failClosed: $failClosed,
                onMissingField: 'throw',
                onError: function (string $m) use (&$logged): void {
                    $logged[] = $m;
                },
            ));
            $why = $failClosed ? 'fail_closed' : 'fail open';

            foreach ([1, 2, 3] as $n) {
                $request = self::request();
                $response = self::pass($middleware, $request);
                $lookup = VPNDetectionMiddleware::lookup($request);

                self::assertSame($failClosed ? 403 : 200, $response->getStatusCode(), "{$why}: request {$n}");
                self::assertNull($lookup?->result, "{$why}: nothing is attached");
                self::assertSame('quota_exceeded', $lookup?->error?->kind->value, $why);
                self::assertNull($lookup?->error?->result, "{$why}: a spent quota carries no answer");
            }
            self::assertCount(3, $stub->calls, "{$why}: a spent quota is never retried");
            self::assertCount(1, $logged, "{$why}: one message however many requests are refused");
            self::assertStringContainsString($case['expect']['log']['names'], $logged[0], $why);
        }
    }

    // Nor a refused key, which is an error of its own.
    public function testAFailureThatIsNotAQuotaLogsNothingAtErrorLevel(): void
    {
        foreach ([
            'an outage' => [500, [], ['error' => 'boom']],
            'a throttle' => [429, ['Retry-After' => '1'], ['error' => 'slow down']],
        ] as $why => [$status, $headers, $body]) {
            $logged = [];
            $stub = new Stub(Stub::lookups(['146.70.116.130' => ['status' => $status, 'headers' => $headers, 'body' => $body]]));
            $middleware = self::middleware(new MwOptions(
                client: self::client($stub),
                ipSelector: fn (Request $r): string => '146.70.116.130',
                blockCondition: ['isVpn' => true],
                onError: function (string $m) use (&$logged): void {
                    $logged[] = $m;
                },
            ));

            self::assertSame(200, self::pass($middleware, self::request())->getStatusCode(), $why);
            self::assertSame([], $logged, $why);
        }
    }

    /** A condition on the new ISP proxy flag blocks a served ISP proxy through the middleware, and passes any other. */
    public function testAConditionOnIsIspproxyBlocksAServedIspProxy(): void
    {
        $proxy = [
            'ip' => self::PUBLIC_IP, 'is_vpn' => false, 'is_ispproxy' => true,
            'ispproxy' => ['provider' => 'brightdata', 'provider_name' => 'Bright Data',
                'first_seen' => '2026-12-01', 'last_seen' => '2026-12-03', 'confidence' => 'high'],
        ];
        $other = ['ip' => self::PUBLIC_IP, 'is_vpn' => false, 'is_ispproxy' => false, 'ispproxy' => new \stdClass()];
        foreach ([['isIspproxy' => true], ['ispproxy' => ['confidence' => ['high', 'medium']]]] as $condition) {
            foreach ([[$proxy, 403], [$other, 200]] as [$body, $status]) {
                $warnings = [];
                $middleware = self::middleware(new MwOptions(
                    client: self::client(self::serving($body)),
                    ipSelector: fn (Request $r): string => self::PUBLIC_IP,
                    blockCondition: $condition,
                    onWarn: function (string $m) use (&$warnings): void {
                        $warnings[] = $m;
                    },
                ));
                $why = json_encode($condition) . ($status === 403 ? ' on an ISP proxy' : ' on any other');
                self::assertSame($status, self::pass($middleware, self::request())->getStatusCode(), $why);
                self::assertSame([], $warnings, "{$why}: no plan gap");
            }
        }
    }

    public function testCorpusRefusesAConditionThatConstrainsNothing(): void
    {
        foreach (self::corpus()['invalidConditions'] as $case) {
            $refused = false;
            try {
                self::middleware(new MwOptions(blockCondition: self::toIdiom($case['condition'])));
            } catch (\InvalidArgumentException $e) {
                $refused = str_contains($e->getMessage(), 'constrains nothing');
            }
            self::assertTrue($refused, "{$case['name']}: {$case['why']}");
        }
    }
}
