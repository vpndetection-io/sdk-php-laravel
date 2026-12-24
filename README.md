# [<img src="https://s3.vpndetection.io/vpndetection-public/brand/mark.svg" alt="VPNDetection" height="28"/>](https://vpndetection.io/?utm_source=readme&utm_medium=referral&utm_campaign=sdk-php-laravel) VPNDetection Laravel Middleware

[![Packagist](https://img.shields.io/packagist/v/vpndetection/laravel.svg)](https://packagist.org/packages/vpndetection/laravel)
[![license](https://img.shields.io/packagist/l/vpndetection/laravel.svg)](LICENSE)

Laravel middleware that tells a route whether its visitor came through a VPN, Tor or a proxy, with a config file for what to refuse. It is [VPNDetection](https://vpndetection.io/?utm_source=readme&utm_medium=referral&utm_campaign=sdk-php-laravel)'s official package, and until you change that file it refuses nobody.

## Getting Started

```bash
composer require vpndetection/laravel
php artisan vendor:publish --tag=vpndetection-config
```

It runs on Laravel 10 to 13 with PHP 8.2 or newer. If Composer picks a 2.x release, an older Guzzle in your lock file is the reason, and `composer require vpndetection/laravel -W` gets you the current one.

Set `VPNDETECTION_API_KEY` in your `.env` to an API key ([a free one](https://app.vpndetection.io/auth/signup?utm_source=readme&utm_medium=referral&utm_campaign=sdk-php-laravel) will do, no card needed), then give the middleware a short name. On Laravel 10 that goes into `$middlewareAliases` in `app/Http/Kernel.php`.

```php
// bootstrap/app.php
use VPNDetection\Laravel\VPNDetectionMiddleware;

->withMiddleware(function (Middleware $middleware): void {
    $middleware->alias(['visitor' => VPNDetectionMiddleware::class]);
})
```

Say you pay your customers a bonus for each friend they bring. Some of them bring themselves, over and over, each time from a new address. So the route to watch is the one where an invitation is accepted:

```php
// routes/web.php
Route::post('/invites/accept', AcceptInvite::class)->middleware('visitor');
```

```php
// app/Http/Controllers/AcceptInvite.php
namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use VPNDetection\Laravel\VPNDetectionMiddleware;

class AcceptInvite extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        return response()->json(['bonus' => match ($this->decide($request)) {
            'allow' => 'paid today',
            'limit' => 'paid after the first order',
            'record' => 'paid tomorrow',
        }]);
    }

    private function decide(Request $request): string
    {
        $found = VPNDetectionMiddleware::lookup($request);
        $friend = $found?->result;
        if ($friend === null) {
            Log::error('invite not checked', ['address' => $found?->ip, 'why' => $found?->error?->kind->value]);

            return 'record';
        }

        return match (true) {
            $friend->isRelay => 'allow',
            $friend->isTor, $friend->isVpn => 'limit',
            default => 'allow',
        };
    }
}
```

`limit` keeps nobody out. A friend on a VPN joins like the others, and the bonus waits until they order something, which an invented friend never does. Friends on iCloud Private Relay, or in an office behind a company gateway, are `isRelay` and get theirs today. `record` is for the friend nobody could check. The log line keeps the address, so you have until tomorrow to look it up again.

In a feature test you can be anyone. This one makes a real lookup, of an ExpressVPN server in Istanbul:

```php
$this->withServerVariables(['REMOTE_ADDR' => '168.222.67.123'])
    ->postJson('/invites/accept')
    ->assertJson(['bonus' => 'paid after the first order']);
```

## See what `$request->ip()` says in production

That is the address the middleware looks up, and Laravel believes no proxy you haven't named:

| Laravel runs on | Behind | `$request->ip()` is |
| --- | --- | --- |
| PHP-FPM | nginx or Apache alone | the visitor's, with nothing to set |
| Octane | nginx | `127.0.0.1` |
| either | a load balancer | the load balancer's, usually private |
| either | a CDN | the CDN's, and public |

In the second and third rows, no visitor is ever on a VPN, because a private address flags nobody. Once an hour PHP's own error log (not Laravel's) says that the address "is not a public address". Name your proxies and it stops (on Laravel 10 they go into `$proxies` in `app/Http/Middleware/TrustProxies.php`):

```php
$middleware->trustProxies(at: ['127.0.0.1', '10.0.0.0/8']);
```

With `at: '*'`, Laravel believes whoever connects, which is safe only if nobody can reach the app except through the proxy. Behind two proxies in a row it isn't enough, and every visitor looks like the outer one.

A CDN's address comes with no warning at all. If Cloudflare is the only way in, take the visitor from its header with a class of your own, and name the method in `config/vpndetection.php` as `'ip_selector' => [App\Support\Visitor::class, 'address']`:

```php
namespace App\Support;

use Illuminate\Http\Request;

class Visitor
{
    public static function address(Request $request): ?string
    {
        return $request->header('CF-Connecting-IP') ?? $request->ip();
    }
}
```

**Keep closures out of that file.** With one in it, `php artisan config:cache` and `optimize` fail, and so does your deploy. `Selectors::header('CF-Connecting-IP')` and `Selectors::xff(1)`, which come with the package, can go there too. Give `xff()` the number of proxies in front of your app. With none, or more than the header lists, it takes the left-most `X-Forwarded-For` entry, which the visitor can write. For other setups, see [the visitor's address](https://docs.vpndetection.io/get-started/visitor-address?utm_source=readme&utm_medium=referral&utm_campaign=sdk-php-laravel).

## Refuse before the controller runs

If no route behind the middleware has any use for Tor, one line in `config/vpndetection.php` answers it with a `403`:

```php
'block_condition' => ['isTor' => true],
```

| A condition such as | Refuses |
| --- | --- |
| `[['isTor' => true], ['isPubproxy' => true]]` | either of the two, since a list means "or" (the second on [a plan that answers it](https://vpndetection.io/pricing?utm_source=readme&utm_medium=referral&utm_campaign=sdk-php-laravel)) |
| `['isVpn' => true, 'location' => ['country' => ['TR', 'NL']]]` | VPN addresses in Turkey and the Netherlands |
| `['vpn' => ['provider' => 'expressvpn']]` | one service, on a plan that names it |
| `['dcproxy' => ['hits' => ['gte' => 5]]]` | datacenter proxies seen five times or more, on a plan that counts them |

A `false` is ignored in there, so "unless it is a relay" belongs in the controller. A condition of nothing but `false`, like `['isVpn' => false]`, would refuse the whole world, so the middleware won't start on one and its routes answer with a 500. Open one of them after you change the file. [Block conditions](https://docs.vpndetection.io/get-started/web-apps?utm_source=readme&utm_medium=referral&utm_campaign=sdk-php-laravel) has the rest.

For a page of your own, add `'on_blocked' => [App\Http\Refused::class, 'page']`, a static method that takes the request and what was found and returns a response.

## Allow fewer tries from a hidden address

`throttle` can use the answer as well, but Laravel sorts it ahead of most middleware, whatever the order on your route, and it would find no lookup there. Move it (from Laravel 11.31):

```php
// bootstrap/app.php
use Illuminate\Routing\Middleware\ThrottleRequests;

$middleware->prependToPriorityList(before: ThrottleRequests::class, prepend: VPNDetectionMiddleware::class);
```

```php
// app/Providers/AppServiceProvider.php
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use VPNDetection\Laravel\VPNDetectionMiddleware;

// in boot()
RateLimiter::for('invites', function (Request $request) {
    $friend = VPNDetectionMiddleware::lookup($request)?->result;
    $hidden = ! $friend?->isRelay && ($friend?->isTor || $friend?->isVpn);

    return Limit::perHour($hidden ? 3 : 20)->by(
        $request->user()?->id ?: VPNDetectionMiddleware::lookup($request)?->ip ?? $request->ip()
    );
});
```

The route then takes `->middleware(['visitor', 'throttle:invites'])`. Count by account where you have one. Whoever hides their address can also change it.

## Name the routes that need it

`Route::middleware('visitor')->group(...)` covers several. Avoid `$middleware->append(...)`: it runs before the router, so you pay a lookup for every new address that asks for a page, `/wp-login.php` included.

## Tell Googlebot from its imitators

With `'allow_bots' => true`, a request that claims to be a crawler is looked up together with its `User-Agent`. A real one is never refused, whatever your condition says, and `['userAgent' => ['verdict' => 'spoofed']]` as the condition refuses the ones that lie. It takes a plan that answers the verdict, and without one PHP's error log says so. Per address, up to four different agents an hour are asked about.

## The day your key stops working

Every visitor gets in, no condition is tried, and `$found->error` knows why. `'fail_closed' => true` refuses everybody instead, on every route that has the middleware, which few apps can afford ([which ones](https://docs.vpndetection.io/get-started/production?utm_source=readme&utm_medium=referral&utm_campaign=sdk-php-laravel)). Your own machine isn't locked out by it, since `127.0.0.1` is answered without asking us.

A used-up quota is written to Laravel's log as `quota_exceeded`, and a wrong or revoked key as `unauthorized` or `forbidden`, each once a minute at most. A failure that passes by itself (`network`, `server_error`, `rate_limited`) goes to PHP's error log, and so does a warning when no key reached the middleware at all. When you change the key in `.env`, run `config:cache` again, or production goes on with the old one.

## What a visitor waits for

The first request from an address waits for one lookup, 2.5 seconds at the longest, with no second try. The answer then stays in your app's cache for an hour, where other servers find it too if they share that cache. In a new app that is the `database` store (since Laravel 11), so it saves you the lookup and costs a query. `'cache_store' => 'redis'` moves the answers to Redis and leaves the rest of your cache alone. For millions of visitors a day, [a file on your own server](https://docs.vpndetection.io/get-started/api-or-database?utm_source=readme&utm_medium=referral&utm_campaign=sdk-php-laravel) needs no lookups at all.

## Keys of `config/vpndetection.php`

| Key | Default | What it changes |
| --- | --- | --- |
| `api_key` | `env('VPNDETECTION_API_KEY')` | your key |
| `block_condition` | `null` | whom to refuse |
| `on_blocked` | a JSON `403` | what they get |
| `ip_selector` | `$request->ip()` | whose address is looked up |
| `skip` | no request | a method that returns `true` for requests to leave alone; `lookup()` is `null` there |
| `timeout`, `retries` | `2.5`, `0` | seconds a visitor may wait, and further attempts |
| `cache_store` | your default store | where answers stay; `false` forgets them after the request |
| `fail_closed` | `false` | refuse when no answer comes |
| `allow_bots` | `false` | let proven crawlers past the condition |
| `on_missing_field` | `'warn'` | what a condition on a field outside your plan does: `'warn'`, `'ignore'` or `'throw'` |
| `on_warn`, `on_error` | PHP's error log, Laravel's log | where warnings go, and errors such as a used-up quota or a refused key |
| `base_url` | our API | a stand-in to rehearse failures with |
| `client` | made from these keys | a `VPNDetection\Client`, to set in a test |

A key it doesn't know is named in a warning with the nearest one it does, and changes nothing. So a misspelled `block_condition` refuses nobody.

## What `null` tells you

A field outside your plan is `null`, which an `if` takes for a no. PHP's error log names it once an hour if your condition relies on it. Your controllers get no such help, so know [what your plan answers](https://docs.vpndetection.io/get-started/plans-and-fields?utm_source=readme&utm_medium=referral&utm_campaign=sdk-php-laravel#a-missing-field-is-not-false).

```php
$friend->isHosting;             // null with a free key, whoever it is
$friend->isHosting === false;   // true only if somebody checked
```

## Other Libraries

There are official VPNDetection client libraries available for many languages including PHP, Python, Go, Java, Ruby, and many popular frameworks such as Django, Rails, and Laravel. See our GitHub at https://github.com/vpndetection-io for more.

## About VPNDetection

VPN Detection API: Accurate anonymity detection identifying VPNs, residential proxies, hosting servers, Tor nodes, CDNs, relays and more.

[<picture><source media="(prefers-color-scheme: dark)" srcset="https://s3.vpndetection.io/vpndetection-public/brand/logo-dark.svg"><img src="https://s3.vpndetection.io/vpndetection-public/brand/logo.svg" alt="VPNDetection" height="40"/></picture>](https://vpndetection.io/?utm_source=readme&utm_medium=referral&utm_campaign=sdk-php-laravel)

## License

This project is licensed under the [MIT License](LICENSE).
