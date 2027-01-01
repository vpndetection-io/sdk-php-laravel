# Changelog

What each release changed for you, newest first. Each line is a commit's summary, linked to its full description and diff. Releases before 2.0.4 are described by their release commits.

## 3.1.0 - 2027-01-01

### Features

- Require PHP 8.3 and vpndetection 5.6.0 so filtered lists of rules still block ([`5a14864`](https://github.com/vpndetection-io/sdk-php-laravel/commit/5a14864647e491a1e7ffda4dac0c0ecf60fdcee0))

### Fixes

- Accept retry counts such as 03 and 2.0 and respect a supplied client ([`78d20e0`](https://github.com/vpndetection-io/sdk-php-laravel/commit/78d20e05c6970780524a2f3fd458ba4966b45138))

## 3.0.19 - 2026-12-31

### Fixes

- Require vpndetection 5.5.2: an any-of entry that names nothing no longer blocks ([`39cd36a`](https://github.com/vpndetection-io/sdk-php-laravel/commit/39cd36abcd11e3607daed3da688b463890e58e64))
- Refuse a retries setting that is no whole number ([`5715596`](https://github.com/vpndetection-io/sdk-php-laravel/commit/57155965a6f0925aac0e7b5f92ef8ee2e567fb36))

## 3.0.18 - 2026-12-29

### Fixes

- Require vpndetection 5.5.1: a visitor's address written with its port is read ([`54fecef`](https://github.com/vpndetection-io/sdk-php-laravel/commit/54fecefba5334b625f24533725b6e0d4dc989d65))

## 3.0.17 - 2026-12-28

### Features

- Require vpndetection 5.5.0: match on proxies, five more crawlers, long batch lines ([`309143f`](https://github.com/vpndetection-io/sdk-php-laravel/commit/309143fcf7eb3e3e02d1e3ae13b17703e03093ca))

## 3.0.16 - 2026-12-27

### Fixes

- Require vpndetection 5.4.3: a base URL no request can be sent to stops the app, not the check ([`b455c02`](https://github.com/vpndetection-io/sdk-php-laravel/commit/b455c02568323657db6339f1bae0930ec920adb6))

## 3.0.15 - 2026-12-27

### Fixes

- Require vpndetection 5.4.2: recognize 4 more crawlers, log a base URL that answers 404, and keep secrets out of errors ([`c04a0f9`](https://github.com/vpndetection-io/sdk-php-laravel/commit/c04a0f91d66f0b383ec2b851e85eebde8c00377a))

## 3.0.14 - 2026-12-26

### Fixes

- Read a blank timeout as the default, and refuse one that is no number ([`5cdc6cd`](https://github.com/vpndetection-io/sdk-php-laravel/commit/5cdc6cd81ab097f5c56f3c52f354d67a2c8dc367))

## 3.0.13 - 2026-12-26

### Fixes

- Require vpndetection 5.4.1: recognize 8 more crawlers, and refuse an answer missing a required member ([`b04f33d`](https://github.com/vpndetection-io/sdk-php-laravel/commit/b04f33d8ccddf9bbb176688ff0a32f4e74bc1b69))

## 3.0.12 - 2026-12-25

### Features

- Require vpndetection 5.4.0: text that is no IP address is refused, and Lookup says when an agent was withheld ([`b77b7d7`](https://github.com/vpndetection-io/sdk-php-laravel/commit/b77b7d77e3497e5fe5a2ac0ab1872763eee6e162))

### Fixes

- Refuse an on_blocked that cannot be called when the middleware is built ([`902feda`](https://github.com/vpndetection-io/sdk-php-laravel/commit/902feda73b1b827934c41ff665129fbf0a41a7d8))

## 3.0.11 - 2026-12-24

### Features

- Require vpndetection 5.3.0: a refused key and a failed lookup are logged, and a long User-Agent no longer gets past a block ([`e0e255d`](https://github.com/vpndetection-io/sdk-php-laravel/commit/e0e255de045e6a551dc97d8f7e634de29e8f7f2e))

### Fixes

- Selectors::header() and Selectors::xff() work with config:cache ([`f489889`](https://github.com/vpndetection-io/sdk-php-laravel/commit/f48988925788563ee82bd49c0315e8ad000c4f29))

## 3.0.10 - 2026-12-23

### Fixes

- Require vpndetection 5.2.7: allowBots remembers only a public address ([`7e2c5f7`](https://github.com/vpndetection-io/sdk-php-laravel/commit/7e2c5f7146d75ddbf5aac1d9fca97d4fdbab00ab))

## 3.0.9 - 2026-12-22

### Fixes

- Require vpndetection 5.2.6: zoned addresses, and one private warning ([`db19b4f`](https://github.com/vpndetection-io/sdk-php-laravel/commit/db19b4f9f541e5b5a14921c5a34eb50c3ddd5250))

## 3.0.8 - 2026-12-21

### Fixes

- Require vpndetection 5.2.5: a NaN bound is refused when built ([`f06073d`](https://github.com/vpndetection-io/sdk-php-laravel/commit/f06073d9edb1ab64a063eb8a2ad343c8a57d073e))

## 3.0.7 - 2026-12-19

### Fixes

- Require vpndetection 5.2.4: guzzle 7.19.1 or 8.8.1 ([`9c6f4c3`](https://github.com/vpndetection-io/sdk-php-laravel/commit/9c6f4c34e1efb2d765ffc7d1c82c4d4a9a249c16))

## 3.0.6 - 2026-12-08

### Fixes

- Warn of a config key the middleware does not read, naming the nearest one ([`4ceb416`](https://github.com/vpndetection-io/sdk-php-laravel/commit/4ceb4160188b3794549c6f4eece2dea7a2c4061b))

## 3.0.5 - 2026-12-07

### Fixes

- Require vpndetection/vpndetection 5.2.3: a spent quota is logged once a minute, and warnings once an hour, across requests ([`38775e6`](https://github.com/vpndetection-io/sdk-php-laravel/commit/38775e6173ff6f2a0ac382422b2ed0a1ec50c53e))

## 3.0.4 - 2026-12-06

### Fixes

- Require vpndetection/vpndetection 5.2.2: a bad batch entry or build is refused ([`a5e8c4e`](https://github.com/vpndetection-io/sdk-php-laravel/commit/a5e8c4ebaea73026e233aa990745cb88a635343d))

## 3.0.3 - 2026-12-05

### Fixes

- Require vpndetection 5.2.1: a NaN or infinite cache TTL is refused ([`fa380ec`](https://github.com/vpndetection-io/sdk-php-laravel/commit/fa380ec19d205d58662d4425d795f286ab1e220b))

## 3.0.2 - 2026-12-05

### Features

- Require vpndetection 5.2.0: ISP proxy flags, and a spent quota logged once a minute ([`38f2cf0`](https://github.com/vpndetection-io/sdk-php-laravel/commit/38f2cf0c0cd2f62102114036aa14381144cfe77c))

### Fixes

- Read a repeated X-Forwarded-For as one list ([`85fc4ed`](https://github.com/vpndetection-io/sdk-php-laravel/commit/85fc4ed92e264eeec7e15d6798b8fa6f5cda4f18))

## 3.0.1 - 2026-11-29

### Features

- Require vpndetection 5.1.0: a capped answer raises CapReachedException ([`fa0b581`](https://github.com/vpndetection-io/sdk-php-laravel/commit/fa0b58135e5e4e36da5110b0f1634b5061b7b3e2))

## 3.0.0 - 2026-11-29

### Breaking changes

- Require vpndetection 5.0.0: a capped lookup is a failed lookup, logged at error level ([`aa9e019`](https://github.com/vpndetection-io/sdk-php-laravel/commit/aa9e0193061272358c84afb9f55fe59b8ff67d97))

## 2.3.7 - 2026-11-29

### Features

- Require vpndetection/vpndetection 4.23.0: an answer without is_vpn reads ([`eef1a44`](https://github.com/vpndetection-io/sdk-php-laravel/commit/eef1a44dbe8cb33a43a58de42eb1809ea637861d))

## 2.3.6 - 2026-11-27

### Features

- Require vpndetection/vpndetection 4.22.0: a keyless answer without the AS's type reads ([`ec247b9`](https://github.com/vpndetection-io/sdk-php-laravel/commit/ec247b9b91d6504c07f6b59d02df5fb49fc215f4))

### Fixes

- allow_bots: an address's crawler agents are remembered across requests ([`c27026e`](https://github.com/vpndetection-io/sdk-php-laravel/commit/c27026e4eba3755f248ee658072080b4b9811be4))

## 2.3.5 - 2026-11-26

### Fixes

- Require vpndetection/vpndetection 4.21.1: a condition on the verdict is no plan gap for a request that sent no agent ([`f7caab0`](https://github.com/vpndetection-io/sdk-php-laravel/commit/f7caab0a849f2f6f950ba31d50197c1b9d1961bf))

## 2.3.4 - 2026-11-26

### Features

- Require vpndetection/vpndetection 4.21.0: allowBots sends only a crawler's User-Agent, at most four an address ([`228216f`](https://github.com/vpndetection-io/sdk-php-laravel/commit/228216f837211d153d919cdffad47ecffb4b48ca))

## 2.3.3 - 2026-11-25

### Fixes

- Require vpndetection/vpndetection 4.20.1: its README and doc comments name the Data plan, not the retired plans ([`d5506cb`](https://github.com/vpndetection-io/sdk-php-laravel/commit/d5506cbf22a2946c1dca27a33af4d76c3e246106))

## 2.3.2 - 2026-11-24

### Fixes

- Require vpndetection/vpndetection 4.20.0: a condition on a list member matches any element ([`a9565e6`](https://github.com/vpndetection-io/sdk-php-laravel/commit/a9565e65de87e8c3b821c3ef30c0608abf2a1573))

## 2.3.1 - 2026-11-24

### Fixes

- Require vpndetection/vpndetection 4.19.1: a first_seen or last_seen that is not a day is refused ([`2badb70`](https://github.com/vpndetection-io/sdk-php-laravel/commit/2badb702235a9d2addb1665c29d4021f6bb6d77b))

## 2.3.0 - 2026-11-23

### Features

- Add allow_bots: send the request's User-Agent, and let a verified crawler through ([`36d0e6a`](https://github.com/vpndetection-io/sdk-php-laravel/commit/36d0e6a0a4e76c765b8e64d70ad2ae810a3c3587))

### Fixes

- Require vpndetection/vpndetection 4.19.0: the user agent a lookup sends, and the middleware's allowBots ([`50fc7fb`](https://github.com/vpndetection-io/sdk-php-laravel/commit/50fc7fbafe909c6d678f94fc247ccc98952075a0))

## 2.2.21 - 2026-11-22

### Fixes

- Require vpndetection/vpndetection 4.18.0: is_bot and bot, and the AS's country and RPKI status required ([`45cdc33`](https://github.com/vpndetection-io/sdk-php-laravel/commit/45cdc331d1b0630c38a33a86858c26c86394e4c1))

## 2.2.20 - 2026-11-20

### Fixes

- Require vpndetection/vpndetection 4.17.0: the network, service, company and abuse members ([`5696837`](https://github.com/vpndetection-io/sdk-php-laravel/commit/5696837db95189defb7eaa05fa7ed6b4304a248f))

## 2.2.19 - 2026-11-19

### Fixes

- Require vpndetection/vpndetection 4.16.1: re-pinned to spec 2026.11.18 ([`f03b692`](https://github.com/vpndetection-io/sdk-php-laravel/commit/f03b6924e2a955497c3db41dd740eb8c83d2d929))

## 2.2.18 - 2026-11-18

### Fixes

- Require vpndetection/vpndetection 4.16.0: vocabulary values as served, plan name and cap_reached ([`a3a0a20`](https://github.com/vpndetection-io/sdk-php-laravel/commit/a3a0a20f82a22d79760a65310a3a4af47f893066))

## 2.2.17 - 2026-11-15

### Fixes

- Require vpndetection 4.15.0: is_bogon on every answer, and provider_name beside each provider ([`16aafc0`](https://github.com/vpndetection-io/sdk-php-laravel/commit/16aafc0ac1e351d725ca02e451e46a9192eca88b))

## 2.2.16 - 2026-11-11

### Fixes

- Require vpndetection 4.14.1: the free plan's daily trial, never a trial key ([`2f78617`](https://github.com/vpndetection-io/sdk-php-laravel/commit/2f786179289a510fdc795ccd10283dcf9459860d))

## 2.2.15 - 2026-11-11

### Features

- Require vpndetection 4.14.0: trial_expired on a trial key's answers ([`42ce639`](https://github.com/vpndetection-io/sdk-php-laravel/commit/42ce6392a09d7f8068829f881b2194f3532ee607))

## 2.2.14 - 2026-11-11

### Fixes

- Require vpndetection 4.13.2: the Unlimited tier and its terms ([`347d073`](https://github.com/vpndetection-io/sdk-php-laravel/commit/347d0734a0e70c321919c4ac7b825f0ddfbdba33))

## 2.2.13 - 2026-11-11

### Fixes

- Require vpndetection 4.13.1: plainer words on lookups without a key ([`b22fdb0`](https://github.com/vpndetection-io/sdk-php-laravel/commit/b22fdb0a4527636629900ff03d4d901c0a81c430))

## 2.2.12 - 2026-11-11

### Features

- Require vpndetection 4.13.0: a lookup without a key answers more ([`e5c7433`](https://github.com/vpndetection-io/sdk-php-laravel/commit/e5c7433aafcf6133396106e31fd5465dad9f469b))

## 2.2.11 - 2026-11-07

### Features

- Require vpndetection 4.12.0: downloads take the build a webhook names ([`93e0c74`](https://github.com/vpndetection-io/sdk-php-laravel/commit/93e0c749bb3671203263547209b5e706a260d6cf))

## 2.2.10 - 2026-11-02

### Fixes

- Require vpndetection 4.11.3: a bad per-call retry count or concurrency is refused ([`027c868`](https://github.com/vpndetection-io/sdk-php-laravel/commit/027c86855b5933007d4bb64aaf9f3c92f34f61bc))

## 2.2.9 - 2026-10-30

### Fixes

- Require vpndetection 4.11.2: a lowercase t or z in a date-time reads, a final newline is refused ([`4a44442`](https://github.com/vpndetection-io/sdk-php-laravel/commit/4a44442175c59898dc4883abd669b317b7e0ef1e))

## 2.2.8 - 2026-10-26

### Fixes

- Require vpndetection 4.11.1: re-pinned to the 2026.10.25 spec ([`07ec3ef`](https://github.com/vpndetection-io/sdk-php-laravel/commit/07ec3ef10ae651365e837f661f503c478318501a))

## 2.2.7 - 2026-10-21

### Fixes

- Require vpndetection 4.11.0, which refuses an answer of the wrong type ([`199b1ca`](https://github.com/vpndetection-io/sdk-php-laravel/commit/199b1ca405e33c50410d644969fb83594604f7b2))

## 2.2.6 - 2026-10-20

### Features

- Require vpndetection 4.10.0: lookup results carry location and asn ([`67a03e5`](https://github.com/vpndetection-io/sdk-php-laravel/commit/67a03e51300342d5c923176317efd8bfc0479352))

## 2.2.5 - 2026-10-19

### Fixes

- Require vpndetection 4.9.0: num_ports and num_proxies in the pubproxy detail ([`b6eda5b`](https://github.com/vpndetection-io/sdk-php-laravel/commit/b6eda5b3c59f2ad3449916fb37c2da248bcd7899))

## 2.2.4 - 2026-10-18

### Fixes

- Require vpndetection 4.8.0: isPubproxy and the pubproxy detail ([`287004c`](https://github.com/vpndetection-io/sdk-php-laravel/commit/287004c533baea9819703e7d9d900bcf5818bc48))

## 2.2.3 - 2026-10-17

### Features

- Require vpndetection 4.7.0: OauthMetadata carries registration_endpoint ([`96e4557`](https://github.com/vpndetection-io/sdk-php-laravel/commit/96e4557849b7b98dc3bd7a6170081ffcd8efd811))

## 2.2.2 - 2026-10-16

### Fixes

- Require vpndetection 4.6.2: the spec re-pinned to 2026.10.15 ([`f8b3c85`](https://github.com/vpndetection-io/sdk-php-laravel/commit/f8b3c85a635c37f6052baa915790b4342e724a0c))

## 2.2.1 - 2026-10-15

### Fixes

- Require vpndetection 4.6.1: OAuth discovery and device authorization retry an unreadable answer ([`ff65a33`](https://github.com/vpndetection-io/sdk-php-laravel/commit/ff65a33bad2bd09568e1acca29f02d1826052061))

## 2.2.0 - 2026-10-13

### Features

- Keep answers in the app's cache store between requests ([`e2ef841`](https://github.com/vpndetection-io/sdk-php-laravel/commit/e2ef8418863cc3cb94c7ebc28b72595109874c6f))

## 2.1.1 - 2026-10-10

### Fixes

- Require vpndetection/vpndetection 4.5.2: the spec re-pinned to 2026.10.09 ([`21da651`](https://github.com/vpndetection-io/sdk-php-laravel/commit/21da6517a51b96157a973e85daf9ce22a56c74c2))

## 2.1.0 - 2026-10-10

### Features

- Support Laravel 13 ([`0f5a52f`](https://github.com/vpndetection-io/sdk-php-laravel/commit/0f5a52f085a2ec44edae59a7a246c984ac3eb525))

## 2.0.10 - 2026-10-07

### Fixes

- Require vpndetection 4.5.1: unreadable answers retry as server_error ([`f0e44d6`](https://github.com/vpndetection-io/sdk-php-laravel/commit/f0e44d62926602a328e23173545c102808f185df))

## 2.0.9 - 2026-10-04

### Features

- Require vpndetection 4.5.0: the authorization code sign-in ([`f824f30`](https://github.com/vpndetection-io/sdk-php-laravel/commit/f824f306130c049c099f14eb3d97e60a5474bfe4))

## 2.0.8 - 2026-10-04

### Fixes

- Require vpndetection 4.4.3, re-pinned to spec 2026.10.03 ([`aa5d74f`](https://github.com/vpndetection-io/sdk-php-laravel/commit/aa5d74f434da632fc540a27f6274c45388df97ae))

## 2.0.7 - 2026-09-29

### Fixes

- Require vpndetection 4.4.2: 26 more reserved ranges are answered locally ([`4116646`](https://github.com/vpndetection-io/sdk-php-laravel/commit/41166461d987efb29e7c97a52b8149e96ef8eb40))

## 2.0.6 - 2026-09-28

### Fixes

- Require vpndetection 4.4.1: IPv4-mapped visitors are looked up, not waved through ([`b723460`](https://github.com/vpndetection-io/sdk-php-laravel/commit/b7234607bf97033a724242d365528888c95594e2))

## 2.0.5 - 2026-09-27

### Features

- Require vpndetection 4.4.0: OauthMetadata carries clientIdMetadataDocumentSupported ([`e3e3ea6`](https://github.com/vpndetection-io/sdk-php-laravel/commit/e3e3ea61e10fd43a500b2e4b1d685c4f8dd7f060))

## 2.0.4 - 2026-09-23

### Fixes

- Raise the vpndetection/vpndetection floor to 4.3.2 ([`b00458b`](https://github.com/vpndetection-io/sdk-php-laravel/commit/b00458b9d69f91a0e3f33487b93544be417cfdc0))
