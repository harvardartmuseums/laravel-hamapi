<?php

declare(strict_types=1);

namespace Harvardartmuseums\HamAPI\DTOs;

use ArrayAccess;
use ArrayIterator;
use Countable;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Contracts\Support\Jsonable;
use Illuminate\Support\Collection;
use IteratorAggregate;
use JsonSerializable;
use LogicException;
use Traversable;

/**
 * One page of results from a list endpoint.
 *
 * Iterate it for its records. Array access (`$response['info']`,
 * `$response['records']`) mirrors the raw API shape. `toArray()` returns
 * the raw response. (The client removes the API key from the next/prev
 * URLs unless `hamapi.expose_api_key` is enabled.)
 *
 * @template TRecord of Record
 *
 * @implements ArrayAccess<string, mixed>
 * @implements IteratorAggregate<int, TRecord>
 * @implements Arrayable<string, mixed>
 */
final class ApiResponse implements Arrayable, ArrayAccess, Countable, IteratorAggregate, Jsonable, JsonSerializable
{
    /**
     * @param  array<string, mixed>  $info
     * @param  array<int, TRecord>  $records
     * @param  array<string, mixed>  $aggregations
     * @param  array<string, mixed>  $facets
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public readonly array $info,
        public readonly array $records,
        public readonly array $aggregations = [],
        public readonly array $facets = [],
        private readonly array $raw = [],
    ) {}

    /**
     * @template T of Record
     *
     * @param  array<string, mixed>  $data
     * @param  class-string<T>  $recordClass
     *
     * @return self<T>
     */
    public static function fromArray(array $data, string $recordClass = Record::class): self
    {
        $records = array_map(
            fn ($record) => $recordClass::fromArray(is_array($record) ? $record : []),
            array_values($data['records'] ?? [])
        );

        return new self(
            info: $data['info'] ?? [],
            records: $records,
            aggregations: $data['aggregations'] ?? [],
            facets: $data['facets'] ?? [],
            raw: $data,
        );
    }

    /**
     * Remove the `apikey` query parameter from a URL the API echoed back.
     */
    public static function withoutApiKey(string $url): string
    {
        $parts = parse_url($url);
        if ($parts === false || ! isset($parts['query'])) {
            return $url;
        }

        $query = implode('&', array_filter(
            explode('&', $parts['query']),
            fn ($pair) => ! str_starts_with($pair, 'apikey=')
        ));

        $base = strtok($url, '?');
        $fragment = isset($parts['fragment']) ? '#'.$parts['fragment'] : '';

        return $base.($query !== '' ? '?'.$query : '').$fragment;
    }

    /**
     * @return Collection<int, TRecord>
     */
    public function records(): Collection
    {
        return new Collection($this->records);
    }

    /**
     * @return TRecord|null
     */
    public function first(): ?Record
    {
        return $this->records[0] ?? null;
    }

    public function isEmpty(): bool
    {
        return $this->records === [];
    }

    public function getTotalRecords(): int
    {
        return (int) ($this->info['totalrecords'] ?? 0);
    }

    public function getTotalPages(): int
    {
        return (int) ($this->info['pages'] ?? 0);
    }

    public function getCurrentPage(): int
    {
        return (int) ($this->info['page'] ?? 1);
    }

    public function getPerPage(): int
    {
        return (int) ($this->info['totalrecordsperquery'] ?? count($this->records));
    }

    /**
     * Next page URL (without the API key).
     */
    public function getNextUrl(): ?string
    {
        return $this->info['next'] ?? null;
    }

    /**
     * Previous page URL (without the API key).
     */
    public function getPreviousUrl(): ?string
    {
        return $this->info['prev'] ?? null;
    }

    public function hasNextPage(): bool
    {
        return $this->getNextUrl() !== null;
    }

    public function hasPreviousPage(): bool
    {
        return $this->getPreviousUrl() !== null;
    }

    /**
     * Facet buckets keyed by facet name (only when `facets` was requested).
     *
     * @return array<string, mixed>
     */
    public function getFacets(): array
    {
        return $this->facets;
    }

    /**
     * Raw Elasticsearch aggregations (only when `aggregation` was requested).
     *
     * @return array<string, mixed>
     */
    public function getAggregations(): array
    {
        return $this->aggregations;
    }

    public function count(): int
    {
        return count($this->records);
    }

    /**
     * @return Traversable<int, TRecord>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->records);
    }

    /**
     * The raw API response (records as arrays, API key removed from links).
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->raw !== [] ? $this->raw : [
            'info' => $this->info,
            'records' => array_map(fn (Record $r) => $r->toArray(), $this->records),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function toJson($options = 0): string
    {
        return (string) json_encode($this->toArray(), $options);
    }

    public function offsetExists(mixed $offset): bool
    {
        return $this->offsetGet($offset) !== null;
    }

    public function offsetGet(mixed $offset): mixed
    {
        return match ($offset) {
            'info' => $this->info,
            'records' => $this->records,
            'aggregations' => $this->aggregations ?: null,
            'facets' => $this->facets ?: null,
            default => $this->raw[$offset] ?? null,
        };
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new LogicException(self::class.' is read-only.');
    }

    public function offsetUnset(mixed $offset): void
    {
        throw new LogicException(self::class.' is read-only.');
    }
}
