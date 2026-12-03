<?php

declare(strict_types=1);

namespace Harvardartmuseums\HamAPI\Facades;

use Harvardartmuseums\HamAPI\DTOs\ApiResponse;
use Harvardartmuseums\HamAPI\DTOs\Record;
use Harvardartmuseums\HamAPI\DTOs\SimilarResults;
use Harvardartmuseums\HamAPI\Services\Builders\PersonQueryBuilder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\LazyCollection;

/**
 * @method static PersonQueryBuilder query()
 * @method static PersonQueryBuilder name(string $name)
 * @method static PersonQueryBuilder displayName(string $displayName)
 * @method static PersonQueryBuilder birthPlace(string $birthPlace)
 * @method static PersonQueryBuilder deathPlace(string $deathPlace)
 * @method static PersonQueryBuilder role(array|string $role)
 * @method static PersonQueryBuilder gender(string $gender)
 * @method static PersonQueryBuilder culture(array|string $culture)
 * @method static PersonQueryBuilder personId(int $personId)
 * @method static PersonQueryBuilder objectCountRange(int $min, int $max)
 * @method static PersonQueryBuilder minObjectCount(int $count)
 * @method static PersonQueryBuilder dateRange(int $yearStart, int $yearEnd)
 * @method static PersonQueryBuilder size(int $size)
 * @method static PersonQueryBuilder limit(int $limit)
 * @method static PersonQueryBuilder page(int $page)
 * @method static PersonQueryBuilder offset(int $offset)
 * @method static PersonQueryBuilder from(int $from)
 * @method static PersonQueryBuilder sort(string $sort)
 * @method static PersonQueryBuilder sortOrder(string $order)
 * @method static PersonQueryBuilder fields(array|string $fields)
 * @method static PersonQueryBuilder facets(array|string $facets, ?int $size = null)
 * @method static PersonQueryBuilder where(string $field, mixed $value)
 * @method static PersonQueryBuilder withParameters(array $parameters)
 * @method static PersonQueryBuilder whereQuery(string $clause)
 * @method static PersonQueryBuilder whereField(string $field, array|string|int|float $value)
 * @method static PersonQueryBuilder whereFieldBetween(string $field, string|int|float|null $min, string|int|float|null $max)
 * @method static PersonQueryBuilder updatedSince(DateTimeInterface|string $since)
 * @method static PersonQueryBuilder updatedBefore(DateTimeInterface|string $before)
 * @method static PersonQueryBuilder updatedBetween(DateTimeInterface|string $from, DateTimeInterface|string $to)
 * @method static PersonQueryBuilder updatedWithin(DateInterval|string $window)
 * @method static PersonQueryBuilder usedBy(string|int $groupId)
 * @method static PersonQueryBuilder fresh()
 * @method static Record find(string|int $id)
 * @method static ApiResponse get()
 * @method static array getRaw()
 * @method static LengthAwarePaginator paginate(?int $perPage = null, string $pageName = 'page', ?int $page = null)
 * @method static ?Record first()
 * @method static int count()
 * @method static ApiResponse all()
 * @method static bool exists()
 * @method static LazyCollection lazyById(int $chunkSize = 100)
 * @method static bool chunkById(int $count, callable $callback)
 * @method static PersonQueryBuilder aggregations(array $aggregations)
 * @method static PersonQueryBuilder search(string $query)
 *
 * @see \Harvardartmuseums\HamAPI\Services\Builders\PersonQueryBuilder
 */
class People extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return PersonQueryBuilder::class;
    }

    /**
     * Resolve a new instance of the query builder.
     */
    public static function getFacadeRoot()
    {
        return app(PersonQueryBuilder::class);
    }

    /**
     * Create a new query builder instance.
     */
    public static function query(): PersonQueryBuilder
    {
        return app(PersonQueryBuilder::class);
    }
}