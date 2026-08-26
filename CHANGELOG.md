# Changelog

All notable changes to `laravel-anaf` will be documented in this file.

## v0.5.0 - 2026-08-26

### What's Changed

* PHP 8.5 support, Pest 5 and eFactura cache config fix by @pristavu in https://github.com/pristavu/laravel-anaf/pull/8
* Retries, rate limiting, token auto-refresh, typed TaxPayer DTOs and fixes by @pristavu in https://github.com/pristavu/laravel-anaf/pull/9

**Full Changelog**: https://github.com/pristavu/laravel-anaf/compare/v0.4.0...v0.5.0

## Unreleased

### What's Changed

* PHP 8.5 support (composer constraint + CI matrix)
* Test suite runs on Pest 5 / PHPUnit 13 on PHP >= 8.4 (Pest 4 is kept for PHP 8.3)
* Fix: `ANAF_EFACTURA_CACHE_ENABLED=false` was only honoured for the first `downloadInvoice()` call on a connector; it now stays disabled for every request. `disableCaching()` / `invalidateCache()` remain one-shot flags for the next request.
* Retries: new `anaf.retries` config (`ANAF_RETRY_TRIES`, `ANAF_RETRY_INTERVAL`, `ANAF_RETRY_EXPONENTIAL_BACKOFF`) applied to the eFactura and TaxPayer connectors. `AnafException` now extends Saloon's `RequestException` so failed responses are retried.
* Fix: `AccessToken::authenticator()` passed `expires_at` as a raw string; it now passes a `DateTimeImmutable` so `hasExpired()` works. The dead `token` cast was renamed to `access_token`.
* Fix: `Extract` now throws a clear `RuntimeException` when the archive cannot be opened or lacks the invoice / `semnatura_*.xml` entry, instead of silently producing uninitialized properties. Non-XML entries are ignored.
* `messages()` validates `days` (1-60) up-front and the parameter is no longer nullable.
* Fix: default `ANAF_EFACTURA_CACHE_TTL` was `84600`; it is now `86400` (24h).
* `Anaf::eFactura()` accepts an `AccessTokenAuthenticator` or the `AccessToken` model and transparently refreshes expired tokens (`onTokenRefresh()` callback; the model is persisted automatically).
* Client-side rate limiting for eFactura (saloonphp/rate-limit-plugin) with per-endpoint daily quotas under `anaf.efactura.rate_limit`, counters shared through a Laravel cache store.
* `allMessages()` — lazy iteration over every page of `listaMesajePaginatie`.
* `anaf:messages {cif}` artisan command for quick debugging.
* `Pristavu\Anaf\Rules\Cif` validation rule.
* **Breaking:** TaxPayer responses are typed — `vatStatus()` returns `VatStatusResponse` (`->data` is a `VatStatus` DTO), `vatStatuses()` returns `VatStatusBatchResponse` (`->found` / `->notFound` collections) and `balanceSheet()` returns `BalanceSheetResponse` (`->data` is a `BalanceSheet` DTO). The raw ANAF payload stays available on `->raw`.
* **Breaking:** `AnafException` extends Saloon's `RequestException`; use `->getResponse()` instead of the removed public `$response` property.
* `ANAF_PROXY` now also applies to the eFactura connector.
* `uploadInvoice()`, `uploadInvoiceB2C()`, `convertInvoice()`, `validateInvoice()` and `messagesPaginated()` no longer accept `null` for parameters that had non-null defaults.
* PHPStan runs at level 8; `composer test:mutate` added (Pest mutation testing).
* `composer test:types` / `test:type-coverage` run with an explicit 1G memory limit so they no longer crash on a default `php.ini`

## v0.4.0 - 2026-07-06

### What's Changed

* Laravel 13 support, batch VAT status lookup and ANAF_PROXY by @pristavu in https://github.com/pristavu/laravel-anaf/pull/7

**Full Changelog**: https://github.com/pristavu/laravel-anaf/compare/v0.3.0...v0.4.0

## v0.3.0 - 2025-10-21

### What's Changed

* Feat/extend by @pristavu in https://github.com/pristavu/laravel-anaf/pull/4

**Full Changelog**: https://github.com/pristavu/laravel-anaf/compare/v0.2.0...v0.3.0

## v0.2.0 - 2025-10-17

### What's Changed

* chore(deps): bump stefanzweifel/git-auto-commit-action from 6 to 7 by @dependabot[bot] in https://github.com/pristavu/laravel-anaf/pull/2
* Feat/extend by @pristavu in https://github.com/pristavu/laravel-anaf/pull/3

### New Contributors

* @dependabot[bot] made their first contribution in https://github.com/pristavu/laravel-anaf/pull/2
* @pristavu made their first contribution in https://github.com/pristavu/laravel-anaf/pull/3

**Full Changelog**: https://github.com/pristavu/laravel-anaf/compare/v0.1.1...v0.2.0

## v0.1.1 - 2025-10-11

**Full Changelog**: https://github.com/pristavu/laravel-anaf/compare/v0.1.0...v0.1.1

## v1.0.0 - 2025-10-11

**Full Changelog**: https://github.com/pristavu/laravel-anaf/commits/v1.0.0
