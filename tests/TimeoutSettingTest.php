<?php

declare(strict_types=1);

namespace VPNDetection\Laravel\Tests;

use VPNDetection\Client;
use VPNDetection\Laravel\VPNDetectionMiddleware;
use VPNDetection\Laravel\VPNDetectionServiceProvider;
use VPNDetection\Middleware\Options;
use InvalidArgumentException;
use Orchestra\Testbench\TestCase;
use ReflectionProperty;

/** What the `timeout` and `retries` keys read as: `env()` gives a string, and an empty one for a blank variable. */
final class TimeoutSettingTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [VPNDetectionServiceProvider::class];
    }

    public function testABlankTimeoutIsTheDefaultRatherThanNoLimit(): void
    {
        foreach (['', '  ', null] as $blank) {
            self::assertSame(2.5, $this->timeout($blank), var_export($blank, true));
        }
    }

    public function testANumberIsKeptAsGiven(): void
    {
        foreach ([[1.5, 1.5], ['1.5', 1.5], [3, 3.0], ['0', 0.0]] as [$given, $want]) {
            self::assertSame($want, $this->timeout($given), var_export($given, true));
        }
    }

    public function testTextThatIsNoNumberIsRefused(): void
    {
        foreach (['soon', '500ms', '2,5', false, true] as $wrong) {
            try {
                $this->timeout($wrong);
                self::fail(var_export($wrong, true) . ' was taken');
            } catch (InvalidArgumentException $e) {
                self::assertStringContainsString('timeout', $e->getMessage());
            }
        }
    }

    public function testRetriesIsAWholeNumberOrTheDefault(): void
    {
        foreach ([[null, 0], ['', 0], ['  ', 0], [2, 2], ['3', 3], ['0', 0]] as [$given, $want]) {
            self::assertSame($want, $this->built('retries', $given)->retries, var_export($given, true));
        }
        foreach (['twice', '1.5', 1.5, true, false, '9223372036854775808', '2.0000000000000001'] as $wrong) {
            try {
                $this->built('retries', $wrong);
                self::fail(var_export($wrong, true) . ' was taken');
            } catch (InvalidArgumentException $e) {
                self::assertStringContainsString('retries', $e->getMessage());
            }
        }
    }

    public function testAnIntegerRetryCountCanHaveLeadingOrTrailingZeroes(): void
    {
        foreach ([['03', 3], ['2.0', 2], [' 00.00 ', 0], [2.0, 2]] as [$given, $want]) {
            self::assertSame($want, $this->built('retries', $given)->retries, var_export($given, true));
        }
    }

    public function testAnInjectedClientKeepsItsOwnRetries(): void
    {
        $client = new Client();
        $this->app['config']->set('vpndetection.client', $client);
        self::assertSame($client, $this->built('retries', 'unused')->client);
    }

    private function timeout(mixed $configured): float
    {
        return $this->built('timeout', $configured)->timeout;
    }

    private function built(string $key, mixed $configured): Options
    {
        $this->app['config']->set('vpndetection.api_key', 'k');
        $this->app['config']->set("vpndetection.{$key}", $configured);
        $this->app->forgetInstance(VPNDetectionMiddleware::class);

        $middleware = $this->app->make(VPNDetectionMiddleware::class);
        $core = (new ReflectionProperty($middleware, 'core'))->getValue($middleware);
        return (new ReflectionProperty($core, 'options'))->getValue($core);
    }
}
