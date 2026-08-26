# Changelog

All notable changes to `laravel-anaf` will be documented in this file.

## Unreleased

### What's Changed

* PHP 8.5 support (composer constraint + CI matrix)
* Test suite runs on Pest 5 / PHPUnit 13 on PHP >= 8.4 (Pest 4 is kept for PHP 8.3)
* Fix: `ANAF_EFACTURA_CACHE_ENABLED=false` was only honoured for the first `downloadInvoice()` call on a connector; it now stays disabled for every request. `disableCaching()` / `invalidateCache()` remain one-shot flags for the next request.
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
