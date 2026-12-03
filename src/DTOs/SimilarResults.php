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
 * Results of /{endpoint}/{id}/similar: one ranked list per similarity signal.
 *
 *   /object: visual, concrete, interpretive, mixed
 *   /image:  semantic, perceptual, color
 *
 * Each record carries a `_score` (see Record::getScore()). Scores are only
 * comparable within one signal; use fused() to blend signals by rank.
 *
 * @template TRecord of Record
 *
 * @implements ArrayAccess<string, array<int, TRecord>>
 * @implements IteratorAggregate<string, Collection<int, TRecord>>
 * @implements Arrayable<string, mixed>
 */
final class SimilarResults implements Arrayable, ArrayAccess, Countable, IteratorAggregate, Jsonable, JsonSerializable
{
    /** Signal names returned by /object/{id}/similar. */
    public const OBJECT_SIGNALS = ['visual', 'concrete', 'interpretive', 'mixed'];

    /** Signal names returned by /image/{id}/similar. */
    public const IMAGE_SIGNALS = ['semantic', 'perceptual', 'color'];

    /**
     * @param  array<string, array<int, TRecord>>  $signals
     */
    public function __construct(public readonly array $signals) {}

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
        $signals = [];
        foreach ($data as $name => $records) {
            if (! is_array($records)) {
                continue;
            }
            $signals[(string) $name] = array_map(
                fn ($record) => $recordClass::fromArray(is_array($record) ? $record : []),
                array_values($records)
            );
        }

        return new self($signals);
    }

    /**
     * Names of the signals in this result, e.g. ['visual', 'concrete', ...].
     *
     * @return array<int, string>
     */
    public function signalNames(): array
    {
        return array_keys($this->signals);
    }

    /**
     * Records for one signal, best match first (empty if the source record has
     * no data for that signal).
     *
     * @return Collection<int, TRecord>
     */
    public function signal(string $name): Collection
    {
        return new Collection($this->signals[$name] ?? []);
    }

    public function has(string $name): bool
    {
        return ($this->signals[$name] ?? []) !== [];
    }

    public function isEmpty(): bool
    {
        foreach ($this->signals as $records) {
            if ($records !== []) {
                return false;
            }
        }

        return true;
    }

    /**
     * Distinct ids across all (or the given) signals.
     *
     * @param  array<int, string>|null  $signals
     *
     * @return array<int, int|string>
     */
    public function ids(?array $signals = null): array
    {
        $ids = [];
        foreach ($this->selected($signals) as $records) {
            foreach ($records as $record) {
                $id = $record->getId();
                if ($id !== null) {
                    $ids[(string) $id] = $id;
                }
            }
        }

        return array_values($ids);
    }

    /**
     * One de-duplicated list across signals, ranked by Reciprocal Rank Fusion:
     * each record scores sum(1 / (k + rank)) over the signals it appears in, so
     * records that several signals agree on rise to the top. Raw `_score`s are
     * not compared, since they are on different scales per signal.
     *
     * @param  array<int, string>|null  $signals  Signals to blend (default: all)
     * @param  array<string, float>  $weights  Optional per-signal weight (default 1.0)
     *
     * @return Collection<int, TRecord>
     */
    public function fused(?int $limit = null, ?array $signals = null, array $weights = [], int $k = 60): Collection
    {
        $scores = [];
        $records = [];

        foreach ($this->selected($signals) as $name => $list) {
            $weight = $weights[$name] ?? 1.0;
            foreach (array_values($list) as $rank => $record) {
                $key = (string) ($record->getId() ?? spl_object_id($record));
                $scores[$key] = ($scores[$key] ?? 0.0) + $weight / ($k + $rank + 1);
                $records[$key] ??= $record;
            }
        }

        arsort($scores);
        $ranked = array_map(fn ($key) => $records[$key], array_keys($scores));

        return new Collection($limit === null ? $ranked : array_slice($ranked, 0, $limit));
    }

    public function count(): int
    {
        return count($this->signals);
    }

    /**
     * @return Traversable<string, Collection<int, TRecord>>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator(array_map(fn ($records) => new Collection($records), $this->signals));
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function toArray(): array
    {
        return array_map(
            fn ($records) => array_map(fn (Record $r) => $r->toArray(), $records),
            $this->signals
        );
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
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
        return isset($this->signals[$offset]);
    }

    /**
     * @return array<int, TRecord>|null
     */
    public function offsetGet(mixed $offset): mixed
    {
        return $this->signals[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new LogicException(self::class.' is read-only.');
    }

    public function offsetUnset(mixed $offset): void
    {
        throw new LogicException(self::class.' is read-only.');
    }

    /**
     * @param  array<int, string>|null  $names
     *
     * @return array<string, array<int, TRecord>>
     */
    private function selected(?array $names): array
    {
        return $names === null
            ? $this->signals
            : array_intersect_key($this->signals, array_flip($names));
    }
}
