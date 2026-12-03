<?php

declare(strict_types=1);

namespace Harvardartmuseums\HamAPI\Services;

use Carbon\CarbonInterval;
use DateInterval;
use DateTimeInterface;
use Harvardartmuseums\HamAPI\Contracts\HamApiClientInterface;
use Harvardartmuseums\HamAPI\DTOs\ApiResponse;
use Harvardartmuseums\HamAPI\DTOs\Record;
use Harvardartmuseums\HamAPI\DTOs\SimilarResults;
use Harvardartmuseums\HamAPI\Exceptions\RecordNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use InvalidArgumentException;
use LogicException;

/**
 * @template TRecord of Record
 */
abstract class QueryBuilder
{
    /**
     * DTO class that records from this endpoint are wrapped in.
     *
     * @var class-string<TRecord>
     */
    protected string $recordClass = Record::class;

    protected array $parameters = [];

    protected ?int $id = null;

    protected string $endpoint;

    protected HamApiClientInterface $client;

    /**
     * Lucene clauses ANDed onto the `q` parameter when the request is sent.
     *
     * @var array<int, string>
     */
    protected array $queryClauses = [];

    public function __construct(HamApiClientInterface $client)
    {
        $this->client = $client;
    }

    /**
     * Set the number of records to return.
     */
    public function size(int $size): static
    {
        $this->parameters['size'] = max(0, min($size, $this->maxSize()));

        return $this;
    }

    /**
     * Largest page size the API accepts for this endpoint (larger values are clamped).
     */
    protected function maxSize(): int
    {
        return match ($this->endpoint) {
            'object', 'person', 'exhibition', 'publication', 'gallery', 'activity', 'site' => 100,
            'place' => 5000,
            default => 1000,
        };
    }

    /**
     * Alias for size method.
     */
    public function limit(int $limit): static
    {
        return $this->size($limit);
    }

    /**
     * Set the page number.
     */
    public function page(int $page): static
    {
        $this->parameters['page'] = $page;

        return $this;
    }

    /**
     * Set the offset (converted to page number).
     */
    public function offset(int $offset): static
    {
        $size = $this->parameters['size'] ?? 10;
        $this->parameters['page'] = (int) floor($offset / $size) + 1;

        return $this;
    }

    /**
     * Alias for offset method.
     */
    public function from(int $from): static
    {
        return $this->offset($from);
    }

    /**
     * Set the sort field.
     */
    public function sort(string $sort): static
    {
        $this->parameters['sort'] = $sort;

        return $this;
    }

    /**
     * Set the sort order.
     */
    public function sortOrder(string $order): static
    {
        $this->parameters['sortorder'] = strtolower($order);

        return $this;
    }

    /**
     * Set fields to return.
     *
     * @param  array<string>|string  $fields
     */
    public function fields(array|string $fields): static
    {
        if (is_array($fields)) {
            $fields = implode(',', $fields);
        }
        $this->parameters['fields'] = $fields;

        return $this;
    }

    /**
     * Request facet buckets ("all" or a list of facet names; /object only).
     * Read them with ApiResponse::getFacets().
     *
     * @param  array<string>|string  $facets
     */
    public function facets(array|string $facets, ?int $size = null): static
    {
        if (is_array($facets)) {
            $facets = implode(',', $facets);
        }
        $this->parameters['facets'] = $facets;
        if ($size !== null) {
            $this->parameters['facet_size'] = max(1, min($size, 100));
        }

        return $this;
    }

    /**
     * Set a generic query parameter.
     */
    public function where(string $field, mixed $value): static
    {
        if (is_array($value)) {
            $value = implode('|', $value);
        }
        $this->parameters[$field] = $value;

        return $this;
    }

    /**
     * Set multiple parameters at once.
     *
     * @param  array<string, mixed>  $parameters
     */
    public function withParameters(array $parameters): static
    {
        foreach ($parameters as $key => $value) {
            $this->where($key, $value);
        }

        return $this;
    }

    /**
     * AND a raw Lucene clause onto the `q` parameter.
     *
     * Every endpoint accepts `q`, so this is how to filter on fields that have
     * no dedicated API parameter (e.g. `roles.role:Artist` on /person).
     * Note: on endpoints with keyword search (object, exhibition, publication,
     * gallery, image, video, audio) the API ignores `q` when `keyword` is set.
     */
    public function whereQuery(string $clause): static
    {
        $clause = trim($clause);
        if ($clause !== '') {
            $this->queryClauses[] = $clause;
        }

        return $this;
    }

    /**
     * Match a field exactly (phrase) via `q`. An array matches any of the values.
     *
     * @param  string|int|float|array<int, string|int|float>  $value
     */
    public function whereField(string $field, string|int|float|array $value): static
    {
        $values = array_map(
            fn ($v) => is_string($v) ? '"'.addcslashes($v, '"\\').'"' : (string) $v,
            (array) $value
        );

        if ($values === []) {
            return $this;
        }

        return $this->whereQuery(count($values) === 1
            ? "{$field}:{$values[0]}"
            : "{$field}:(".implode(' OR ', $values).')');
    }

    /**
     * Inclusive range on a field via `q`. Pass null for an open end.
     */
    public function whereFieldBetween(string $field, string|int|float|null $min, string|int|float|null $max): static
    {
        $min ??= '*';
        $max ??= '*';

        return $this->whereQuery("{$field}:[{$min} TO {$max}]");
    }

    /**
     * Only records whose `lastupdate` is at or after the given moment (inclusive).
     *
     * Sent as `q=lastupdate:>=<UTC timestamp>`, which works on every endpoint
     * and keeps second precision. (The API's `after=lastupdate:` parameter is
     * exclusive, day-granular and only exists on /object and /exhibition.)
     */
    public function updatedSince(DateTimeInterface|string $since): static
    {
        return $this->whereQuery('lastupdate:>='.static::formatDate($since));
    }

    /**
     * Only records whose `lastupdate` is strictly before the given moment.
     */
    public function updatedBefore(DateTimeInterface|string $before): static
    {
        return $this->whereQuery('lastupdate:<'.static::formatDate($before));
    }

    /**
     * Only records updated in [$from, $to).
     */
    public function updatedBetween(DateTimeInterface|string $from, DateTimeInterface|string $to): static
    {
        return $this->updatedSince($from)->updatedBefore($to);
    }

    /**
     * Only records updated within a rolling window ending now,
     * e.g. updatedWithin('2 days') or updatedWithin(new DateInterval('PT6H')).
     */
    public function updatedWithin(DateInterval|string $window): static
    {
        $interval = CarbonInterval::make($window);
        if ($interval === null) {
            throw new InvalidArgumentException('Unrecognised interval: '.(is_string($window) ? $window : 'DateInterval'));
        }

        return $this->updatedSince(Carbon::now()->sub($interval));
    }

    /**
     * Format a date for a Lucene range clause: UTC ISO-8601 with escaped colons.
     */
    protected static function formatDate(DateTimeInterface|string $date): string
    {
        $utc = Carbon::parse($date)->utc()->format('Y-m-d\TH:i:s\Z');

        return str_replace(':', '\\:', $utc);
    }

    /**
     * Restrict to records used by a group (galleries and vocabulary endpoints).
     * Sent as `usedby=group:<id>`. Not supported on /object.
     */
    public function usedBy(int|string $groupId): static
    {
        $this->parameters['usedby'] = 'group:'.$groupId;

        return $this;
    }

    /**
     * Skip the response cache for this query (e.g. for sync/refresh jobs).
     */
    public function fresh(): static
    {
        if (method_exists($this->client, 'withoutCache')) {
            $this->client = $this->client->withoutCache();
        }

        return $this;
    }

    /**
     * The parameters that will be sent to the API, with clauses folded into `q`.
     *
     * @return array<string, mixed>
     */
    public function toParameters(): array
    {
        $parameters = $this->parameters;

        if ($this->queryClauses === []) {
            return $parameters;
        }

        foreach (['keyword', 'semantic'] as $conflict) {
            if (isset($parameters[$conflict]) && $parameters[$conflict] !== '') {
                throw new LogicException(
                    'Query clauses (whereQuery, whereField, updatedSince, ...) are sent in `q`, which the HAM API '
                    ."does not apply as a filter when `{$conflict}` is set."
                );
            }
        }

        $clauses = $this->queryClauses;
        $base = trim((string) ($parameters['q'] ?? ''));
        if ($base !== '' && $base !== '*:*') {
            array_unshift($clauses, "({$base})");
        }

        $parameters['q'] = implode(' AND ', $clauses);

        return $parameters;
    }

    /*
    |--------------------------------------------------------------------------
    | Keyword, semantic and similarity search
    |--------------------------------------------------------------------------
    */

    /** Endpoints that accept `keyword`, `match` and `semantic`. */
    public const SEARCHABLE_ENDPOINTS = ['object', 'exhibition', 'publication', 'gallery', 'image', 'audio', 'video'];

    /** Endpoints that serve /{id}/similar. */
    public const SIMILARITY_ENDPOINTS = ['object', 'image'];

    /**
     * Multi-field keyword search. Plain text is relevance-ranked; Lucene syntax
     * (quotes, AND/OR/NOT, wildcards, -term) is honoured.
     */
    public function keyword(string $keyword): static
    {
        $this->assertEndpoint(self::SEARCHABLE_ENDPOINTS, 'keyword');
        $this->parameters['keyword'] = $keyword;

        return $this;
    }

    /**
     * For plain-text keyword search: require all terms (default) or any term.
     */
    public function match(string $mode): static
    {
        $mode = strtolower($mode);
        if (! in_array($mode, ['all', 'any'], true)) {
            throw new InvalidArgumentException("match must be 'all' or 'any', got '{$mode}'.");
        }
        $this->assertEndpoint(self::SEARCHABLE_ENDPOINTS, 'match');
        $this->parameters['match'] = $mode;

        return $this;
    }

    /**
     * Natural-language (vector) search, e.g. semantic('a landscape with mountains').
     *
     * Combined with keyword() the API fuses both rankings (hybrid search).
     * In semantic mode the API ignores `sort`; filters still apply.
     */
    public function semantic(string $text): static
    {
        $this->assertEndpoint(self::SEARCHABLE_ENDPOINTS, 'semantic');
        $this->parameters['semantic'] = $text;

        return $this;
    }

    /**
     * Records similar to the given record, one ranked list per signal.
     *
     * Filters already on the builder (classification, hasImage, gallery, ...)
     * restrict the neighbours; size()/limit() sets the count per signal and
     * fields() overrides the API's slim default field set.
     *
     * @return SimilarResults<TRecord>
     */
    public function similar(int|string $id): SimilarResults
    {
        $this->assertEndpoint(self::SIMILARITY_ENDPOINTS, 'similar');

        return SimilarResults::fromArray(
            $this->client->similar($this->endpoint, $id, $this->toParameters()),
            $this->recordClass
        );
    }

    /**
     * @param  array<int, string>  $endpoints
     */
    protected function assertEndpoint(array $endpoints, string $feature): void
    {
        if (! in_array($this->endpoint, $endpoints, true)) {
            throw new LogicException(
                "The /{$this->endpoint} endpoint does not support {$feature}; supported: /".implode(', /', $endpoints).'.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Fetching results
    |--------------------------------------------------------------------------
    */

    /**
     * Find a single record by ID.
     *
     * @throws RecordNotFoundException
     *
     * @return TRecord
     */
    public function find(int|string $id): Record
    {
        $method = $this->endpoint;
        $parameters = $this->toParameters();
        $data = method_exists($this->client, $method)
            ? $this->client->$method($id, $parameters)
            : $this->client->get("{$this->endpoint}/{$id}", $parameters);

        return $this->recordClass::fromArray($data);
    }

    /**
     * Get one page of matching records.
     *
     * @return ApiResponse<TRecord>
     */
    public function get(): ApiResponse
    {
        return ApiResponse::fromArray($this->getRaw(), $this->recordClass);
    }

    /**
     * Get one page of matching records as the raw API array.
     *
     * @return array<string, mixed>
     */
    public function getRaw(): array
    {
        $method = $this->collectionMethod();
        $parameters = $this->toParameters();
        if (method_exists($this->client, $method)) {
            return $this->client->$method($parameters);
        }

        return $this->client->get($this->endpoint, $parameters);
    }

    /**
     * A Laravel paginator over the matching records. The page number is read
     * from the request (`?page=`) unless given.
     *
     * The API cannot page past its 10,000-result window; requests beyond it
     * throw ApiRequestException. Use lazyById() to walk larger result sets.
     *
     * @return LengthAwarePaginator<int, TRecord>
     */
    public function paginate(?int $perPage = null, string $pageName = 'page', ?int $page = null): LengthAwarePaginator
    {
        $page ??= Paginator::resolveCurrentPage($pageName);
        $page = max(1, (int) $page);

        $query = clone $this;
        unset($query->parameters['from']);
        $query->size($perPage ?? (int) ($this->parameters['size'] ?? 10))->page($page);
        $perPage = (int) $query->parameters['size'];

        $response = $query->get();

        return new LengthAwarePaginator(
            $response->records,
            $response->getTotalRecords(),
            max(1, $perPage),
            $page,
            ['path' => Paginator::resolveCurrentPath(), 'pageName' => $pageName]
        );
    }

    /**
     * Name of the client method that lists this builder's endpoint.
     */
    protected function collectionMethod(): string
    {
        return match ($this->endpoint) {
            'person' => 'people',
            'gallery' => 'galleries',
            'century' => 'centuries',
            'spectrum' => 'spectra',
            default => $this->endpoint.'s',
        };
    }

    /**
     * Get the first matching record.
     *
     * @return TRecord|null
     */
    public function first(): ?Record
    {
        return (clone $this)->size(1)->get()->first();
    }

    /**
     * Number of matching records (requests size=0, so no records are transferred).
     */
    public function count(): int
    {
        return (clone $this)->size(0)->get()->getTotalRecords();
    }

    /**
     * Alias for get().
     *
     * @return ApiResponse<TRecord>
     */
    public function all(): ApiResponse
    {
        return $this->get();
    }

    /**
     * Whether any record matches.
     */
    public function exists(): bool
    {
        return $this->count() > 0;
    }

    /**
     * Iterate over every matching record using keyset pagination on `id`.
     *
     * Records are fetched in `id` order with `id:>{last id}` added to each
     * request, so it works past the API's 10,000-result paging limit and is
     * stable while records change. Any sort/page/offset on the builder is
     * replaced. Use with updatedSince()/updatedWithin() for refresh jobs.
     * Not available with keyword()/semantic() (relevance has no stable key).
     *
     * @return LazyCollection<int, TRecord>
     */
    public function lazyById(int $chunkSize = 100): LazyCollection
    {
        if ($chunkSize < 1) {
            throw new InvalidArgumentException('Chunk size must be at least 1.');
        }

        return LazyCollection::make(function () use ($chunkSize) {
            $lastId = null;

            while (true) {
                $page = clone $this;
                unset($page->parameters['page'], $page->parameters['from']);
                $page->size($chunkSize)->sort('id')->sortOrder('asc');

                if ($lastId !== null) {
                    $page->whereQuery("id:>{$lastId}");
                }

                $response = $page->get();

                foreach ($response->records as $record) {
                    yield $record;
                }

                $last = $response->records === [] ? null : $response->records[array_key_last($response->records)];
                if ($last === null) {
                    return;
                }

                $lastIdValue = $last->getId();
                if (! is_numeric($lastIdValue)) {
                    throw new LogicException('lazyById() needs records with a numeric `id`.');
                }
                if ($lastId !== null && (int) $lastIdValue <= $lastId) {
                    throw new LogicException('lazyById() made no progress; is the endpoint sorting by `id`?');
                }
                $lastId = (int) $lastIdValue;

                // totalrecords counts what is left after `id:>{previous last id}`.
                if ($response->count() >= $response->getTotalRecords()) {
                    return;
                }
            }
        });
    }

    /**
     * Process every matching record in chunks using keyset pagination on `id`.
     * Return false from the callback to stop early.
     *
     * @param  callable(Collection<int, TRecord>, int): mixed  $callback
     */
    public function chunkById(int $count, callable $callback): bool
    {
        $page = 1;
        foreach ($this->lazyById($count)->chunk($count) as $chunk) {
            if ($callback($chunk->values()->collect(), $page++) === false) {
                return false;
            }
        }

        return true;
    }

    /**
     * Set aggregation parameters (raw Elasticsearch aggregations JSON).
     * Read them with ApiResponse::getAggregations().
     *
     * @param  array<string, mixed>  $aggregations
     */
    public function aggregations(array $aggregations): static
    {
        $this->parameters['aggregation'] = json_encode($aggregations);

        return $this;
    }

    /**
     * Set the Lucene `q` parameter. Clauses from whereQuery()/whereField()/
     * updatedSince() are ANDed onto it.
     */
    public function search(string $query): static
    {
        $this->parameters['q'] = $query;

        return $this;
    }

    /**
     * Alias for search().
     */
    public function query(string $query): static
    {
        return $this->search($query);
    }

    /**
     * Clone the builder.
     */
    public function clone(): static
    {
        return clone $this;
    }

    /**
     * Reset all parameters.
     */
    public function reset(): static
    {
        $this->parameters = [];
        $this->queryClauses = [];
        $this->id = null;

        return $this;
    }
}
