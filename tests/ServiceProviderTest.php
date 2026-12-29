<?php

declare(strict_types=1);

namespace VPNDetection\Laravel\Tests;

use Illuminate\Http\Request;
use Orchestra\Testbench\TestCase;
use Symfony\Component\HttpFoundation\Response;
use VPNDetection\Client;
use VPNDetection\Laravel\Selectors;
use VPNDetection\Laravel\VPNDetectionMiddleware;
use VPNDetection\Laravel\VPNDetectionServiceProvider;
use VPNDetection\Options;

/**
 * The middleware as an app gets it: from the service provider, configured through
 * `config/vpndetection.php`. Every other test builds the core by hand, so a key the
 * provider dropped on its way to the core would pass them all.
 */
final class ServiceProviderTest extends TestCase
{
    private const PUBLIC_IP = '45.83.91.1';

    private Stub $stub;

    protected function getPackageProviders($app): array
    {
        return [VPNDetectionServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $this->stub = new Stub(Stub::lookups([
            self::PUBLIC_IP => ['status' => 200, 'body' => ['ip' => self::PUBLIC_IP, 'is_vpn' => true]],
        ]));
        $app['config']->set('vpndetection.client', new Client(
            new Options(cache: false, retries: 0, httpClient: $this->stub->client),
        ));
        $app['config']->set('vpndetection.ip_selector', static fn (Request $r): string => self::PUBLIC_IP);
        $app['config']->set('vpndetection.block_condition', ['isVpn' => true]);
    }

    /** Some proxies write a visitor's address with its port. Through Laravel's own router and kernel. */
    public function testAVisitorsAddressWrittenWithItsPortIsStillRefused(): void
    {
        $this->app['config']->set('vpndetection.ip_selector', Selectors::header('CF-Connecting-IP'));
        $this->app['router']->get('/gated', static fn (): string => 'ok')->middleware(VPNDetectionMiddleware::class);

        $this->get('/gated', ['CF-Connecting-IP' => self::PUBLIC_IP . ':51234'])->assertForbidden();
        self::assertSame(['/' . self::PUBLIC_IP], $this->stub->calls);
    }

    public function testACappedLookupGoesToLaravelsLogAtErrorLevelUnlessOnErrorIsSet(): void
    {
        $body = [
            'ip' => self::PUBLIC_IP, 'is_relay' => false, 'is_tor' => false, 'cap_reached' => true,
        ];
        $stub = new Stub(Stub::lookups([self::PUBLIC_IP => ['status' => 200, 'body' => $body]]));
        $this->app['config']->set('vpndetection.client', new Client(
            new Options(cache: false, retries: 0, httpClient: $stub->client),
        ));
        $log = new class {
            /** @var list<string> */
            public array $errors = [];

            public function error(string $message): void
            {
                $this->errors[] = $message;
            }
        };
        $this->app->instance('log', $log);

        $middleware = $this->app->make(VPNDetectionMiddleware::class);
        foreach ([1, 2] as $n) {
            $response = $middleware->handle(Request::create('/'), static fn (): Response => new Response('ok'));
            self::assertSame(200, $response->getStatusCode(), "request {$n}: fails open");
        }

        self::assertCount(1, $log->errors, 'one error-level message');
        self::assertStringContainsString('quota_exceeded', $log->errors[0]);

        $taken = [];
        $this->app['config']->set('vpndetection.on_error', static function (string $m) use (&$taken): void {
            $taken[] = $m;
        });
        $this->app->forgetInstance(VPNDetectionMiddleware::class);
        $this->app->make(VPNDetectionMiddleware::class)->handle(Request::create('/'), static fn (): Response => new Response('ok'));

        self::assertCount(1, $taken, 'on_error takes the message');
        self::assertCount(1, $log->errors, 'and Laravel\'s log is left alone');
    }

    public function testWithNoKeyBuildingTheMiddlewareWarnsOnce(): void
    {
        $noKey = json_decode(
            (string) file_get_contents(__DIR__ . '/../testdata/testdata.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        )['middleware']['noKey'];
        $warnings = [];
        $this->app['config']->set('vpndetection.client', null);
        $this->app['config']->set('vpndetection.cache_store', false);
        $this->app['config']->set('vpndetection.on_warn', function (string $m) use (&$warnings): void {
            $warnings[] = $m;
        });

        foreach ($noKey['keys'] as $key) {
            $warnings = [];
            $this->app['config']->set('vpndetection.api_key', $key);
            $this->app->forgetInstance(VPNDetectionMiddleware::class);
            $this->app->make(VPNDetectionMiddleware::class);

            self::assertCount($noKey['warnings'], $warnings, var_export($key, true));
            self::assertStringContainsString($noKey['names'], $warnings[0]);
        }

        $warnings = [];
        $this->app['config']->set('vpndetection.api_key', 'k');
        $this->app->forgetInstance(VPNDetectionMiddleware::class);
        $this->app->make(VPNDetectionMiddleware::class);
        self::assertSame([], $warnings);
    }

    public function testAnOnBlockedThatCannotBeCalledIsRefusedWhenTheMiddlewareIsBuilt(): void
    {
        foreach ([
            'no_such_function', ['App\\Http\\Refused', 'page'], [self::class, 'noSuchMethod'], [self::class, 'getPackageProviders'],
            self::class, true,
        ] as $given) {
            $this->app['config']->set('vpndetection.on_blocked', $given);
            $this->app->forgetInstance(VPNDetectionMiddleware::class);
            try {
                $this->app->make(VPNDetectionMiddleware::class);
                self::fail(var_export($given, true) . ' was taken');
            } catch (\InvalidArgumentException $e) {
                self::assertStringContainsString('on_blocked must be callable', $e->getMessage());
            }
        }
        self::assertSame([], $this->stub->calls);
    }

    public function testAConfiguredConditionRefusesTheRequest(): void
    {
        $middleware = $this->app->make(VPNDetectionMiddleware::class);
        $reached = false;
        $response = $middleware->handle(Request::create('/'), function () use (&$reached): Response {
            $reached = true;
            return new Response('ok');
        });

        self::assertSame(403, $response->getStatusCode());
        self::assertFalse($reached, 'the route answered a blocked request');
        self::assertCount(1, $this->stub->calls);
    }
}
