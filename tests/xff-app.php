<?php

declare(strict_types=1);

// The middleware behind `php -S`, for a test that sends a request carrying two X-Forwarded-For lines
// over a socket. The request is Laravel's own `Request::capture()`, read from the server's globals,
// and the lookup goes to a stand-in HTTP client that records the address it was asked about. It
// answers what the middleware resolved and what was asked, as JSON.

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response as PsrResponse;
use Illuminate\Http\Request;
use Psr\Http\Message\RequestInterface;
use Symfony\Component\HttpFoundation\Response;
use VPNDetection\Client;
use VPNDetection\Laravel\Selectors;
use VPNDetection\Laravel\VPNDetectionMiddleware;
use VPNDetection\Middleware\Core;
use VPNDetection\Middleware\Options as MwOptions;
use VPNDetection\Options;

require __DIR__ . '/../vendor/autoload.php';

$asked = [];
$handler = static function (RequestInterface $request) use (&$asked) {
    $path = $request->getUri()->getPath();
    $asked[] = $path;
    return Create::promiseFor(new PsrResponse(
        200,
        ['Content-Type' => 'application/json'],
        json_encode(['ip' => ltrim($path, '/'), 'is_vpn' => false], JSON_THROW_ON_ERROR),
    ));
};
$client = new Client(new Options(
    cache: false,
    retries: 0,
    httpClient: new GuzzleClient(['handler' => HandlerStack::create($handler)]),
));
$middleware = new VPNDetectionMiddleware(
    new Core(new MwOptions(client: $client, ipSelector: Selectors::xff(1)), Selectors::default()),
    [VPNDetectionMiddleware::class, 'refuse'],
);

$request = Request::capture();
$middleware->handle($request, static fn (Request $r): Response => new Response('ok'));

header('Content-Type: application/json');
echo json_encode(['resolved' => VPNDetectionMiddleware::lookup($request)?->ip, 'asked' => $asked]);
