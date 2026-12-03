<?php

declare(strict_types=1);

namespace Harvardartmuseums\HamAPI\Facades;

use Harvardartmuseums\HamAPI\DTOs\ApiResponse;
use Harvardartmuseums\HamAPI\DTOs\Record;
use Harvardartmuseums\HamAPI\DTOs\SimilarResults;
use Harvardartmuseums\HamAPI\Services\Builders\PublicationQueryBuilder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\LazyCollection;

/**
 * @method static PublicationQueryBuilder query()
 * @method static PublicationQueryBuilder title(string $title)
 * @method static PublicationQueryBuilder publicationType(string $type)
 * @method static PublicationQueryBuilder format(string $format)
 * @method static PublicationQueryBuilder year(int $year)
 * @method static PublicationQueryBuilder yearRange(int $startYear, int $endYear)
 * @method static PublicationQueryBuilder volume(string $volume)
 * @method static PublicationQueryBuilder citation(string $citation)
 * @method static PublicationQueryBuilder objectCountRange(int $min, int $max)
 * @method static PublicationQueryBuilder minObjectCount(int $count)
 * @method static PublicationQueryBuilder temporalOrder()
 * @method static PublicationQueryBuilder size(int $size)
 * @method static PublicationQueryBuilder limit(int $limit)
 * @method static PublicationQueryBuilder page(int $page)
 * @method static PublicationQueryBuilder offset(int $offset)
 * @method static PublicationQueryBuilder from(int $from)
 * @method static PublicationQueryBuilder sort(string $sort)
 * @method static PublicationQueryBuilder sortOrder(string $order)
 * @method static PublicationQueryBuilder fields(array|string $fields)
 * @method static PublicationQueryBuilder facets(array|string $facets, ?int $size = null)
 * @method static PublicationQueryBuilder where(string $field, mixed $value)
 * @method static PublicationQueryBuilder withParameters(array $parameters)
 * @method static PublicationQueryBuilder whereQuery(string $clause)
 * @method static PublicationQueryBuilder whereField(string $field, array|string|int|float $value)
 * @method static PublicationQueryBuilder whereFieldBetween(string $field, string|int|float|null $min, string|int|float|null $max)
 * @method static PublicationQueryBuilder updatedSince(DateTimeInterface|string $since)
 * @method static PublicationQueryBuilder updatedBefore(DateTimeInterface|string $before)
 * @method static PublicationQueryBuilder updatedBetween(DateTimeInterface|string $from, DateTimeInterface|string $to)
 * @method static PublicationQueryBuilder updatedWithin(DateInterval|string $window)
 * @method static PublicationQueryBuilder usedBy(string|int $groupId)
 * @method static PublicationQueryBuilder fresh()
 * @method static PublicationQueryBuilder keyword(string $keyword)
 * @method static PublicationQueryBuilder match(string $mode)
 * @method static PublicationQueryBuilder semantic(string $text)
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
 * @method static PublicationQueryBuilder aggregations(array $aggregations)
 * @method static PublicationQueryBuilder search(string $query)
 *
 * @see \Harvardartmuseums\HamAPI\Services\Builders\PublicationQueryBuilder
 */
class Publications extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return PublicationQueryBuilder::class;
    }

    /**
     * Resolve a new instance of the query builder.
     */
    public static function getFacadeRoot()
    {
        return app(PublicationQueryBuilder::class);
    }

    /**
     * Create a new query builder instance.
     */
    public static function query(): PublicationQueryBuilder
    {
        return app(PublicationQueryBuilder::class);
    }
}