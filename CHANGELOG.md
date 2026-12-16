# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [2.1.1] - 2026-12-16

### Fixed
- Static analysis of facade calls. The facades' `@method` tags for terminal
  methods (`find`, `first`, `get`, `similar`, ...) declared a plain `Record`
  and no exceptions, so PHPStan/Larastan saw `Objects::find()` return `Record`
  rather than `ArtObject`, and reported `catch (RecordNotFoundException)` and
  `catch (ApiRequestException)` around facade calls as dead. Those tags are
  replaced by `@mixin` with the builder (or `HamApiClientInterface` for the
  `HamApi` facade), so analysers read the real signatures, generics and
  `@throws`. The chainable builder methods keep their `@method` tags.
- `ArtObject` declares `imagecount`, `accesslevel` and `imagepermissionlevel`.

## [2.1.0] - 2026-12-16

### Added
- A `ham-api-search` skill for AI agents, installed by Laravel Boost
  (`resources/boost/skills`). It explains how builder calls become API
  parameters and Elasticsearch queries, and when a search change belongs in
  collection-api rather than the app.

## [2.0.1] - 2026-12-03

### Breaking
- Requires Laravel 12 or 13 and PHP 8.2+ (8.3+ for Laravel 13). 2.0.0 also
  allowed Laravel 10/11, but was only tested on 12 and 13. Stay on 1.x for
  Laravel 10 or 11.

### Changed
- CI matrix covers Laravel 12–13 on PHP 8.2–8.4.
- Code style applied with Pint; PHPStan analyses `src/` only.

## [2.0.0] - 2026-12-03

Verified against the current collection-api. See "Upgrading to 2.0" in the
README for migration steps from 0.x and 1.x.

### Breaking
- Query builders return DTOs.
  - `get()`/`all()` return an `ApiResponse`. It is iterable and countable,
    supports array access in the raw API shape, and `toArray()` returns the
    raw response.
  - `find()`/`first()` return a record class: `ArtObject`, `Person`,
    `Exhibition`, `Publication`, `Image` or `Record`.
  - `chunkById()` passes a `Collection` of records.
  - `getRaw()` returns the raw array.
- DTOs rewritten as read-only wrappers around the raw record (property,
  array and dot-notation access). The old typed constructors threw
  `TypeError` on real API data, such as integer `personid` or string
  gallery ids, and on partial `fields=` responses.
- Removed the legacy 0.x API: `Classes\Ham*` and the `Ham*Facade`
  classes, `HamApi`, `HamApiFacade`, the root `BrowseService`,
  `BrowseHelper`, `CacheHelper`, `Traits\BackwardCompatibility`, and the
  `ham*` container bindings.
- Removed builder methods that had no API equivalent:
  - `Objects::contact()`, `hasConservationReport()`, `hasTechnicalReport()`
  - `People::ulanId()`, `viafId()`, `wikipediaId()`
  - `Exhibitions::gallery()`, `organizer()`
  - `Publications::isbn()`, `issn()`, `primaryOnly()`
  - `ClassificationQueryBuilder::parent()`
- `default_params` now defaults to `[]`. Before, `size=10&sort=random` was
  added to every list request, which overrode relevance ordering.
- Removed the `api_url` and `imagecache` config keys. The `HAM_API_URL`
  env var is still read for `base_url`.
- `HamApiClientInterface` gained `images()`, `image()`, `similar()` and
  `withoutCache()`.
- `Exhibition::isCurrent()`/`isPast()`/`isUpcoming()` now work from the
  record's dates. `Publication::isJournal()`/`isCatalog()` were replaced by
  `isBook()`/`isPeriodical()`, based on `format`.

### Added
- Similarity search:
  - `Objects::similar($id)` (signals: visual, concrete, interpretive,
    mixed) and `Images::similar($id)` (signals: semantic, perceptual,
    color). Builder filters restrict the neighbours.
  - `SimilarResults` with `signal()`, `ids()` and `fused()` (Reciprocal
    Rank Fusion across signals, with optional weights).
  - `BrowseService::similar()` and `HamApi::similar()`.
- `semantic()` (natural-language search), `keyword()` and `match()` on
  every endpoint that supports them. `keyword()` plus `semantic()` gives
  hybrid search.
- `Images` facade, `ImageQueryBuilder`, the `Image` DTO (`getUrl()`,
  `getIiifUrl()`), and `HamApi::images()`/`image()`.
- `paginate()`, which returns a Laravel `LengthAwarePaginator` of records;
  `exists()`; and `count()` now requests `size=0`.
- Rolling-window refresh support:
  - `updatedSince()`, `updatedBefore()`, `updatedBetween()` and
    `updatedWithin()`, which send an inclusive, second-precision UTC
    `lastupdate` clause in `q`.
  - `lazyById()`/`chunkById()`, which page by `id` and are not limited by
    the 10,000-result window.
- `fresh()` on builders and `withoutCache()` on the client.
- The full request URL in the request and error logs, and
  `ApiRequestException::getRequestUrl()`. Not-found errors are logged as
  warnings.
- `whereQuery()`, `whereField()`, `whereFieldBetween()` and
  `toParameters()`.
- `RecordNotFoundException`, a subclass of `ApiRequestException`.
- `Record::getScore()` and `getLastUpdate()`; `Person::getRoles()`;
  `Publication::getPublisher()`; `Exhibition::isAtHam()`;
  `ArtObject::isOnView()`.
- Support for Laravel 13 / Testbench 11 / PHPUnit 12, and a CI matrix
  covering Laravel 10–13 on PHP 8.1–8.4.

### Changed
- API error bodies returned with HTTP 200 (`{"error", "status"}`) now throw
  instead of being returned as data.
- Only connection errors, 429 and 5xx responses are retried.
- The HTTP request is built per call, so `Http::fake()` and long-running
  workers behave correctly.
- Filters the API ignored as parameters (person, gallery, classification,
  publication and exhibition fields) are now sent as `q` clauses.
- `exactTitle()` sends `exact_title`. `temporalOrder()` sends
  `sort=chronological`. `usedBy()` sends `usedby=group:<id>`. `facets()`
  sends `facets` (and `facet_size`).
- `size()` is capped at each endpoint's real maximum (100, 1000 or 5000).
- The config file moved to `config/hamapi.php`. The publish tag is
  unchanged: `hamapi-config`.

### Fixed
- The API key is no longer written to logs, and is stripped from the
  `next`/`prev` URLs that the API echoes back. The exception is the `local`
  environment, or when `expose_api_key` / `HAM_API_EXPOSE_KEY` is set, where
  it is kept for debugging.
- `ApiRequestException`s no longer lose their status code.
- `QueryBuilder::get()` for gallery, century and spectrum: it built method
  names like `gallerys`.
- `ArtObject::getPrimaryArtist()` returned null when the first person was
  not an artist.
- The test suite no longer makes live API calls.

## [1.0.0-beta2] - 2025-12-16

### Added
- Complete package modernization for Laravel 10, 11, and 12 compatibility
- PHP 8.1+ support with strict types and modern syntax
- Comprehensive error handling with custom exceptions
- Type-safe DTOs for API responses (ArtObject, Person, Exhibition, Publication)
- Full PHPUnit test suite with comprehensive coverage
- Laravel HTTP client integration replacing manual cURL requests
- Modern caching implementation using Laravel Cache
- Proper dependency injection and service container binding
- GitHub Actions CI/CD pipeline
- PHPStan level 8 static analysis
- Laravel Pint code formatting
- Comprehensive documentation
- Fluent query builders for all resource types
- Resource-specific facades (Objects, People, Exhibitions, Publications)
- Modern BrowseService with intelligent search handling
- Support for all 22 Harvard Art Museums API endpoints

### Changed
- Minimum PHP version requirement to 8.1
- Service provider architecture to use contracts and interfaces
- Configuration structure for better organization
- Error handling to throw specific exceptions instead of returning false
- HTTP requests to use Laravel's HTTP client with retry logic

### Removed
- Legacy PHP 7.x support
- Manual cURL implementations
- Hardcoded configuration values
- Complex manual URL building logic