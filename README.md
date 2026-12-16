# Harvard Art Museums API for Laravel

A Laravel client for the [Harvard Art Museums API](https://github.com/harvardartmuseums/api-docs).

- Fluent query builders that return typed, read-only records
- Laravel pagination, plus `lazyById()`/`chunkById()` for walking whole result sets
- Semantic (natural-language), keyword and hybrid search
- Similarity search ("more like this") for objects and images
- Rolling-window `lastupdate` queries for keeping a local copy in sync
- Caching, retries on transient failures, and exceptions for API errors

## Requirements

- PHP 8.2+ (8.3+ for Laravel 13)
- Laravel 12 or 13

For Laravel 10 or 11, stay on the 1.x line.

## Installation

```bash
composer require harvardartmuseums/laravel-hamapi
```

Add your key to `.env` ([request one here](https://www.harvardartmuseums.org/collections/api)):

```env
HAM_API_KEY=your-api-key-here
```

To customise the configuration, publish it:

```bash
php artisan vendor:publish --tag=hamapi-config
```

| Option | Env | Default |
|---|---|---|
| `api_key` | `HAM_API_KEY` | — (required) |
| `base_url` | `HAM_API_BASE_URL` (or `HAM_API_URL`) | `https://api.harvardartmuseums.org` |
| `cache.enabled` / `ttl` / `prefix` | `HAM_API_CACHE_ENABLED` / `_TTL` / `_PREFIX` | `true` / `900` s / `hamapi` |
| `request.timeout` / `retry_times` / `retry_delay` | `HAM_API_REQUEST_TIMEOUT` / `HAM_API_RETRY_TIMES` / `HAM_API_RETRY_DELAY` | `30` s / `3` / `100` ms |
| `logging.enabled` / `channel` | `HAM_API_LOGGING_ENABLED` / `HAM_API_LOG_CHANNEL` | `true` / `stack` |
| `expose_api_key` | `HAM_API_EXPOSE_KEY` | `null`, which exposes the key only when `APP_ENV=local` (see [Debugging](#debugging)) |
| `default_params` | — | `[]` (merged into every list request) |

## Querying

Each resource has a facade that starts a fresh query builder:
`Objects`, `People`, `Exhibitions`, `Publications`, `Images`
(aliased as `HamObjects`, `HamPeople`, …).

```php
use Harvardartmuseums\HamAPI\Facades\Objects;

$response = Objects::classification(['Paintings', 'Drawings'])
    ->century('19th century')
    ->culture('French')
    ->onView()
    ->hasImage()
    ->sort('rank')->sortOrder('desc')
    ->limit(24)
    ->get();                          // ApiResponse

$response->getTotalRecords();         // 412
foreach ($response as $object) {      // ArtObject records
    echo $object->title, ' — ', $object->getPrimaryArtist();
}

$object = Objects::find(299843);      // ArtObject, or RecordNotFoundException
$first  = Objects::keyword('monet')->first();   // ?ArtObject
$count  = Objects::classification('Prints')->count();
```

Any API parameter without a dedicated method can be set with
`where('param', $value)` (arrays are joined with `|`). Fields with no API
parameter can be filtered through Lucene `q` clauses with
`whereField('field', $value)`, `whereFieldBetween('field', $min, $max)` or
`whereQuery('raw:clause')`. Clauses are ANDed together. `toParameters()`
shows exactly what will be sent.

```php
use Harvardartmuseums\HamAPI\Facades\{People, Exhibitions, Publications};

People::role('Artist')->culture('French')->minObjectCount(10)->get();
Exhibitions::current()->venue('HAM')->get();
Exhibitions::dateRange('2020-01-01', '2023-12-31')->temporalOrder()->get(); // overlapping the range
Publications::yearRange(2010, 2020)->format('Book')->get();
```

### Pagination

`paginate()` returns a standard `LengthAwarePaginator` whose items are
records. The page number is read from `?page=`.

```php
// Controller
return view('collection.index', [
    'objects' => Objects::classification('Prints')->hasImage()->paginate(24),
]);

// Blade
@foreach ($objects as $object) {{ $object->getDisplayTitle() }} @endforeach
{{ $objects->links() }}
```

The API cannot page past its first 10,000 results. Requests beyond that
throw an `ApiRequestException`. To walk a larger set, use `lazyById()`
(see below).

### Search

```php
// Keyword: multi-field, relevance ranked. Lucene syntax is honoured
// ("quoted phrases", AND/OR/NOT, -exclusions, wildcards).
Objects::keyword('Ben Shahn prints')->get();
Objects::keyword('porcelain dog')->match('any')->get();   // any term instead of all

// Semantic: natural-language (vector) search
Objects::semantic('a landscape painting with mountains')->get();
Images::semantic('a portrait of a person looking contemplative')->get();

// Hybrid: keyword and semantic rankings fused by the API (RRF)
Objects::keyword('painting')->semantic('a landscape with mountains')->get();
```

`keyword`, `match` and `semantic` are available on objects, exhibitions,
publications, galleries, images, audio and video. Calling them elsewhere
throws a `LogicException`. In semantic mode the API ignores `sort`, but
filters still apply.

### Similarity

`similar($id)` returns records that resemble a given object or image. You
get one ranked list per similarity signal:

| Endpoint | Signals |
|---|---|
| objects | `visual` (visual description), `concrete`, `interpretive`, `mixed` (discovery hooks) |
| images | `semantic` (generated description), `perceptual` (composition), `color` (palette) |

```php
$similar = Objects::similar(299843);            // SimilarResults<ArtObject>

$similar->signal('visual');                      // Collection of ArtObject, best first
$similar->signal('visual')->first()->getScore(); // 0.87
$similar->signalNames();                         // ['visual', 'concrete', 'interpretive', 'mixed']

// One blended, de-duplicated list. Records that several signals agree on
// rank first (Reciprocal Rank Fusion). Raw scores are not comparable
// across signals, so they are not mixed.
$related = $similar->fused(12);
$related = $similar->fused(12, signals: ['visual', 'concrete'], weights: ['visual' => 2.0]);
```

Filters on the builder restrict the neighbours. `limit()` sets the number of
results per signal, and `fields()` overrides the API's slim default field set:

```php
Objects::onView()->hasImage()->classification('Paintings')->limit(6)->similar($id);
Images::limit(10)->similar($imageId)->signal('color');
```

A signal comes back empty when the source record has no data for it.
`BrowseService::similar($id, $filters, $limit)` accepts the same filter keys
as `BrowseService::search()`.

### Records

Builders wrap each record in a read-only DTO: `ArtObject`, `Person`,
`Exhibition`, `Publication`, `Image`, or a generic `Record` for other
endpoints. A record holds exactly what the API returned, so `fields=` and
new API fields are always safe to use.

```php
$object->title;                   // property access (null if absent)
$object['title'];                 // array access
$object->get('people.0.name');    // dot notation
$object->getId(); $object->getScore(); $object->getLastUpdate(); // Carbon
$object->toArray();               // the raw record

$object->getDisplayTitle(); $object->getPrimaryArtist(); $object->hasImage(); $object->isOnView();
$person->getRoles(); $person->isArtist(); $person->getLifeDates();
$exhibition->getDateRange(); $exhibition->isCurrent(); $exhibition->getPrimaryVenue(); $exhibition->isAtHam();
$publication->getAuthorsString(); $publication->getPublisher(); $publication->getFormattedCitation();
$image->getUrl(width: 800); $image->getIiifUrl('!400,400'); $image->getDescription();
```

`ApiResponse` (from `get()`) is iterable and countable, and provides:
- `records()`, a Collection of records
- `first()` and `isEmpty()`
- `getTotalRecords()`, `getTotalPages()`, `getCurrentPage()` and `getPerPage()`
- `getNextUrl()`/`getPreviousUrl()`, with the API key removed
- `getFacets()` (request them with `facets([...], $size)`) and `getAggregations()`

It also supports array access in the raw API shape
(`$response['info']['totalrecords']`, `$response['records'][0]['title']`),
and `toArray()` returns the raw response.

## Keeping a local copy in sync (rolling-window refresh)

Fetch everything whose `lastupdate` falls in a rolling window, then walk it
with `lazyById()` or `chunkById()`. These page by `id` (`sort=id` plus
`id:>{last id}`) instead of by page number, so they are not limited by the
10,000-result window. A nightly export can touch every object, so this
matters.

```php
Objects::query()
    ->fresh()                    // skip the response cache
    ->updatedWithin('2 days')    // or ->updatedSince($lastRunStartedAt)
    ->lazyById(100)              // 100 is /object's maximum page size
    ->each(function (ArtObject $object) {
        ProxyRecord::updateOrCreate(
            ['type' => 'object', 'ham_id' => $object->getId()],
            ['data' => $object->toArray(), 'ham_lastupdate' => $object->getLastUpdate()],
        );
    });

People::query()->fresh()->updatedWithin('2 days')
    ->chunkById(100, fn (Collection $people) => SyncPeople::dispatch($people->map->toArray()->all()));
```

Make the window a little longer than the schedule interval (for example 2
days for a daily job) so a missed or slow run never leaves a gap.

| Method | Sends |
|---|---|
| `updatedSince($date)` | `lastupdate:>=` (inclusive) |
| `updatedBefore($date)` | `lastupdate:<` (exclusive) |
| `updatedBetween($from, $to)` | both of the above |
| `updatedWithin('6 hours')` | `updatedSince(now() - interval)` |

Dates are sent to the second, in UTC, as a `q` clause, which works on
every endpoint. The API's own `after=lastupdate:` parameter is not used: it
rounds to the end of the day and only exists on objects and exhibitions.
The API does not apply `q` as a filter alongside `keyword` or `semantic`,
so combining them throws a `LogicException`. `lazyById()` replaces any
sort or page you have set. Vocabulary endpoints such as classification may
not populate `lastupdate`.

## Browse service

`BrowseService` combines the website's browse behaviours. A query that looks
like a gallery number or an object number is tried as one before falling
back to keyword search.

```php
use Harvardartmuseums\HamAPI\Services\BrowseService;

$browse = app(BrowseService::class);

$browse->search(['q' => 'monet', 'classification' => 'Paintings', 'onview' => true], offset: 0, limit: 24);
$browse->browseGallery(2200);
$browse->browseExhibition(5000);
$browse->browsePerson(22730, ['role' => 'Artist']);
$browse->random(12, ['hasimage' => 1]);
$browse->similar(299843, ['onview' => true], 6);
```

## Low-level client

The `HamApi` facade (or `HamApiClientInterface` via dependency injection)
returns the raw API arrays:

```php
use Harvardartmuseums\HamAPI\Facades\HamApi;

HamApi::objects(['classification' => 'Paintings', 'size' => 10]);
HamApi::object(299843);
HamApi::similar('object', 299843, ['size' => 5]);
HamApi::get('annotation', ['image' => 288993]);     // any endpoint
HamApi::withoutCache()->objects([...]);
```

## Errors

```php
use Harvardartmuseums\HamAPI\Exceptions\{ApiKeyMissingException, ApiRequestException, RecordNotFoundException};

try {
    $object = Objects::find($id);
} catch (RecordNotFoundException $e) {   // missing or not public (status 404)
    abort(404);
} catch (ApiRequestException $e) {       // anything else
    report($e);                          // $e->getStatusCode(), $e->getResponseBody()
}
```

The API reports most errors (not found, restricted records, invalid
queries, paging past the result window) with **HTTP 200** and an
`{"error": "...", "status": N}` body. The client checks the body and throws
for these. Only connection failures, 429 and 5xx responses are retried.

## Caching

Responses are cached for `cache.ttl` seconds. Errors are never cached. Use
`->fresh()` on a builder, or `withoutCache()` on the client, to bypass the
cache. The HTTP request is built per call, so `Http::fake()` works in your
application's tests.

## Debugging

Every request is logged at `debug` level with its full URL. Failures are
logged at `error` level, or `warning` for not-found, with the URL and the
response body. `ApiRequestException::getRequestUrl()` returns the URL that
failed.

The API key is hidden everywhere: in logs, in exception URLs, and in the
`next`/`prev` links the API echoes back. The exception is when the app
environment is `local`, where it is included so you can copy a URL straight
into a browser or `curl`. Override this with `HAM_API_EXPOSE_KEY=true` or
`false`. Never enable it where logs are shipped or shared.

Responses are cached (including their `next`/`prev` links), so after
changing this setting, clear the cache or wait for `cache.ttl` to expire.

## AI agents

The package ships a `ham-api-search` skill for [Laravel Boost](https://github.com/laravel/boost).
It loads when an agent works on search, and explains how builder calls become
API parameters and Elasticsearch queries. Add the package to your app's Boost
skills with `php artisan boost:install` (or add `harvardartmuseums/laravel-hamapi`
to `packages` in `boost.json` and run `php artisan boost:update`).

For changes that need the API itself, set `HAM_COLLECTION_API_PATH` to a local
checkout of [collection-api](https://github.com/harvardartmuseums/collection-api)
so the agent can find it.

## Upgrading to 2.0

### From 1.x

- **Builders return DTOs instead of arrays.**
  - `get()` and `all()` return an `ApiResponse`.
  - `find()` and `first()` return a record class.
  - `lazyById()` yields records, and `chunkById()` passes a `Collection`
    of records.

  Array access keeps most existing code working (`$r['records'][0]['title']`).
  To get the raw arrays, call `toArray()`, or use `getRaw()` on the builder.
- **The DTOs were rewritten.** Records wrap the raw data instead of using
  typed constructor properties. Properties still read as before
  (`$object->title`). `$dto->data` has been replaced by `toArray()`.
  - `Exhibition::isCurrent()`/`isPast()`/`isUpcoming()` now work from the
    dates.
  - `Publication::isJournal()`/`isCatalog()` were replaced by `isBook()`
    and `isPeriodical()`, based on `format`.
- **`default_params` is now empty.** Before, `size=10&sort=random` was
  added to every list request. Set them in the config if you relied on that.
- **`HamApiClientInterface` gained `images()`, `image()`, `similar()` and
  `withoutCache()`.** This only matters if you implement the interface
  yourself.
- **Removed builder methods.** These have no API equivalent and were
  ignored by the API:
  - `Objects::contact()`, `hasConservationReport()`, `hasTechnicalReport()`
  - `People::ulanId()`, `viafId()`, `wikipediaId()`
  - `Exhibitions::gallery()`, `organizer()`
  - `Publications::isbn()`, `issn()`, `primaryOnly()`
  - `ClassificationQueryBuilder::parent()`
- **`facets()` sends `facets=`.** Before, it sent `facet=`, which the API
  ignored.
- **The `api_url` config key was removed.** Use `base_url`. The
  `HAM_API_URL` env var is still read.

### From 0.x (legacy facades)

The legacy API has been removed: `Classes\Ham*` and `Ham*Facade`,
`HamApi::getDatas()`, the root `BrowseService`, `BrowseHelper` and
`CacheHelper`. Note the differences in return values and errors:

- Legacy `find()` returned `stdClass` objects. `findCount()` returned the
  envelope.
- Errors used to return `false`/`null`. They now throw.

| 0.x | 2.0 |
|---|---|
| `HamObjectFacade::find($id)` | `Objects::find($id)` |
| `HamObjectFacade::limit(12)->from(24)->classification([...])->findCount()` | `Objects::limit(12)->offset(24)->classification([...])->get()` |
| `HamObjectFacade::...->find()` (records only) | `Objects::...->get()->records()` |
| `->onview(true)` / `->gallery('any')` | `->onView()` |
| `->custom(['name' => 'value'])` | `->custom([...])` or `->where('name', 'value')` |
| `->usedby($groupId)` | `->usedBy($groupId)` (galleries and vocabularies) |
| `HamPersonFacade`, `HamExhibitionFacade`, `HamPublicationFacade` | `People`, `Exhibitions`, `Publications` |
| `HamGalleryFacade`, `HamClassificationFacade`, … | `new GalleryQueryBuilder(app(HamApiClientInterface::class))`, `GenericQueryBuilder($client, 'century')`, or `HamApi::galleries([...])` |
| `HamPublicationFacade::getNext($temporalOrder)` | `Publications::whereQuery("temporalorder:>{$n}")->sort('temporalorder')->first()` |
| `HamExhibitionFacade::getNext($temporalOrder)` | `Exhibitions::whereQuery("temporalorder:>{$n}")->temporalOrder()->first()` |
| `Harvardartmuseums\HamAPI\BrowseService::search($filters, $offset, $limit, $sort)` | `app(Services\BrowseService::class)->search(...)`, which returns an `ApiResponse` |
| `HamTour`, `HamUser`, `HamObjectEntries`, `HamCustomCollection*` | No replacement. The API no longer serves these; object entries are now part of the object record. |
| `CacheHelper::cacheify()` | Handle image-host rewriting in the application. (`cacheify()` had been a no-op.) |

## Testing

```bash
composer test        # PHPUnit. The suite never calls the live API.
composer analyse     # PHPStan
composer format      # Pint
```

## License

MIT
