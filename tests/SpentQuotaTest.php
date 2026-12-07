<?php

declare(strict_types=1);

namespace VPNDetection\Laravel\Tests;

use Illuminate\Http\Request;
use Orchestra\Testbench\TestCase;
use Symfony\Component\HttpFoundation\Response;
use VPNDetection\Laravel\VPNDetectionMiddleware;
use VPNDetection\Laravel\VPNDetectionServiceProvider;

/**
 * PHP-FPM, mod_php and the built-in server build the application afresh for every request, and the
 * middleware's core with it, so a bound the core keeps itself is a bound of one request: six requests
 * against a spent quota wrote six error lines. Each request here is a fresh application over one cache
 * on disk, as the provider wires it by default, served by a real origin answering `429`, and what
 * Laravel's own log and PHP's error log hold afterwards is counted.
 */
final class SpentQuotaTest extends TestCase
{
    private const PUBLIC_IP = '146.70.116.130';
    private const PRIVATE_IP = '10.0.0.7';

    /** @var resource|null */
    private static $server = null;
    private static int $port = 0;
    private static string $dir = '';

    /** The `cache_store` the provider reads: null is the app's default store. */
    private string|false|null $cacheStore = null;

    public static function setUpBeforeClass(): void
    {
        self::$dir = sys_get_temp_dir() . '/vpndetection-laravel-quota-' . bin2hex(random_bytes(6));
        mkdir(self::$dir);
        self::$port = random_int(20000, 60000);
        self::$server = proc_open(
            [PHP_BINARY, '-S', '127.0.0.1:' . self::$port, __DIR__ . '/spent-quota-api.php'],
            [0 => ['pipe', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes,
            null,
            ['FAKE_API_DIR' => self::$dir],
        );
        for ($i = 0; $i < 100; $i++) {
            $socket = @fsockopen('127.0.0.1', self::$port);
            if ($socket !== false) {
                fclose($socket);
                return;
            }
            usleep(50_000);
        }
        self::fail('the stand-in API never listened');
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$server !== null) {
            proc_terminate(self::$server);
            proc_close(self::$server);
        }
        self::remove(self::$dir);
    }

    private static function remove(string $path): void
    {
        if (is_dir($path)) {
            foreach (array_diff((array) scandir($path), ['.', '..']) as $entry) {
                self::remove($path . '/' . $entry);
            }
            @rmdir($path);
            return;
        }
        @unlink($path);
    }

    protected function setUp(): void
    {
        // A cache and a log of this test's own, before the first application is built over them.
        self::remove(self::$dir . '/cache');
        @unlink(self::$dir . '/laravel.log');
        @unlink(self::$dir . '/requests.jsonl');
        $this->cacheStore = null;
        parent::setUp();
    }

    protected function getPackageProviders($app): array
    {
        return [VPNDetectionServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('cache.default', 'file');
        $app['config']->set('cache.stores.file.path', self::$dir . '/cache');
        $app['config']->set('logging.default', 'single');
        $app['config']->set('logging.channels.single', [
            'driver' => 'single',
            'path' => self::$dir . '/laravel.log',
            'level' => 'debug',
        ]);
        $app['config']->set('vpndetection.api_key', 'k');
        $app['config']->set('vpndetection.base_url', 'http://127.0.0.1:' . self::$port);
        if ($this->cacheStore !== null) {
            $app['config']->set('vpndetection.cache_store', $this->cacheStore);
        }
    }

    /** One request, as PHP-FPM serves it: the application, the provider's singleton and its core built afresh. */
    private function visit(string $peer): void
    {
        $this->refreshApplication();
        $request = Request::create('/', 'GET', server: ['REMOTE_ADDR' => $peer]);
        $response = $this->app->make(VPNDetectionMiddleware::class)
            ->handle($request, static fn (): Response => new Response('ok'));
        self::assertSame(200, $response->getStatusCode(), 'a spent quota fails open');
    }

    private static function quotaLines(): int
    {
        return preg_match_all(
            '/\.ERROR: \[vpndetection\] quota_exceeded/',
            (string) @file_get_contents(self::$dir . '/laravel.log'),
        );
    }

    private static function lookups(): int
    {
        return count(array_filter(explode("\n", (string) @file_get_contents(self::$dir . '/requests.jsonl'))));
    }

    public function testASpentQuotaIsLoggedOnceAcrossRequestsThroughTheDefaultStore(): void
    {
        foreach ([1, 2, 3] as $_) {
            $this->visit(self::PUBLIC_IP);
        }

        self::assertSame(3, self::lookups(), 'every request asked the API');
        self::assertSame(1, self::quotaLines(), 'three requests, one line in Laravel\'s log');
    }

    public function testWithoutAStoreEachRequestLogsASpentQuota(): void
    {
        $this->cacheStore = false;
        foreach ([1, 2, 3] as $_) {
            $this->visit(self::PUBLIC_IP);
        }

        self::assertSame(3, self::quotaLines(), 'a bound kept per request holds nothing between them');
    }

    public function testAWarningIsGivenOnceAcrossRequestsThroughTheDefaultStore(): void
    {
        $log = (string) tempnam(sys_get_temp_dir(), 'vpndetection-warnings');
        $previous = ini_set('error_log', $log);
        try {
            foreach ([1, 2, 3] as $_) {
                $this->visit(self::PRIVATE_IP);
            }
            self::assertSame(0, self::lookups(), 'a private address is answered locally');
            self::assertSame(1, substr_count((string) file_get_contents($log), 'not a public address'));
        } finally {
            ini_set('error_log', $previous === false ? '' : $previous);
            @unlink($log);
        }
    }
}
