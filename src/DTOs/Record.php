<?php

declare(strict_types=1);

namespace Harvardartmuseums\HamAPI\DTOs;

use ArrayAccess;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Contracts\Support\Jsonable;
use Illuminate\Support\Carbon;
use JsonSerializable;
use LogicException;

/**
 * A single API record.
 *
 * Wraps the record exactly as the API returned it, so partial responses
 * (`fields=`) and new API fields never break it. Read fields as properties
 * (`$record->title`), with dot notation (`$record->get('people.0.name')`)
 * or as an array (`$record['title']`). Records are read-only.
 *
 * Subclasses add typed helpers for their endpoint.
 *
 * @implements ArrayAccess<string, mixed>
 * @implements Arrayable<string, mixed>
 */
class Record implements Arrayable, ArrayAccess, Jsonable, JsonSerializable
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    final public function __construct(protected readonly array $attributes = []) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): static
    {
        return new static($data);
    }

    /**
     * The record's `id`.
     */
    public function getId(): int|string|null
    {
        return $this->attributes['id'] ?? null;
    }

    /**
     * Relevance score, present on similarity results (and with `debug`).
     */
    public function getScore(): ?float
    {
        $score = $this->attributes['_score'] ?? null;

        return is_numeric($score) ? (float) $score : null;
    }

    /**
     * When the record last changed, from its `lastupdate` field.
     */
    public function getLastUpdate(): ?Carbon
    {
        $value = $this->attributes['lastupdate'] ?? null;

        return is_string($value) && $value !== '' ? Carbon::parse($value) : null;
    }

    /**
     * Read a field, using dot notation for nested values (`people.0.name`).
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return data_get($this->attributes, $key, $default);
    }

    public function has(string $key): bool
    {
        return data_get($this->attributes, $key) !== null;
    }

    public function __get(string $key): mixed
    {
        return $this->attributes[$key] ?? null;
    }

    public function __isset(string $key): bool
    {
        return isset($this->attributes[$key]);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->attributes;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->attributes;
    }

    public function toJson($options = 0): string
    {
        return (string) json_encode($this->attributes, $options);
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->attributes[$offset]);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->attributes[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new LogicException(static::class.' is read-only.');
    }

    public function offsetUnset(mixed $offset): void
    {
        throw new LogicException(static::class.' is read-only.');
    }

    /**
     * Entries from a list of people (`people`) with one of the given roles.
     *
     * @param  array<int, string>  $roles
     *
     * @return array<int, array<string, mixed>>
     */
    protected function peopleWithRole(array $roles): array
    {
        $people = $this->attributes['people'] ?? [];
        if (! is_array($people)) {
            return [];
        }

        return array_values(array_filter(
            $people,
            fn ($person) => is_array($person) && in_array($person['role'] ?? null, $roles, true)
        ));
    }
}
