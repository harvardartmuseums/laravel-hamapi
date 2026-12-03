<?php

declare(strict_types=1);

namespace Harvardartmuseums\HamAPI\Facades;

use Harvardartmuseums\HamAPI\DTOs\ApiResponse;
use Harvardartmuseums\HamAPI\DTOs\Record;
use Harvardartmuseums\HamAPI\DTOs\SimilarResults;
use Harvardartmuseums\HamAPI\Services\Builders\ExhibitionQueryBuilder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\LazyCollection;

/**
 * @method static ExhibitionQueryBuilder query()
 * @method static ExhibitionQueryBuilder title(string $title)
 * @method static ExhibitionQueryBuilder status(string $status)
 * @method static ExhibitionQueryBuilder venue(array|string $venue)
 * @method static ExhibitionQueryBuilder beginDate(string $date)
 * @method static ExhibitionQueryBuilder endDate(string $date)
 * @method static ExhibitionQueryBuilder dateRange(string $startDate, string $endDate)
 * @method static ExhibitionQueryBuilder current()
 * @method static ExhibitionQueryBuilder past()
 * @method static ExhibitionQueryBuilder upcoming()
 * @method static ExhibitionQueryBuilder hasImage(bool $hasImage = true)
 * @method static ExhibitionQueryBuilder exhibitionId(int $exhibitionId)
 * @method static ExhibitionQueryBuilder temporalOrder()
 * @method static ExhibitionQueryBuilder size(int $size)
 * @method static ExhibitionQueryBuilder limit(int $limit)
 * @method static ExhibitionQueryBuilder page(int $page)
 * @method static ExhibitionQueryBuilder offset(int $offset)
 * @method static ExhibitionQueryBuilder from(int $from)
 * @method static ExhibitionQueryBuilder sort(string $sort)
 * @method static ExhibitionQueryBuilder sortOrder(string $order)
 * @method static ExhibitionQueryBuilder fields(array|string $fields)
 * @method static ExhibitionQueryBuilder facets(array|string $facets, ?int $size = null)
 * @method static ExhibitionQueryBuilder where(string $field, mixed $value)
 * @method static ExhibitionQueryBuilder withParameters(array $parameters)
 * @method static ExhibitionQueryBuilder whereQuery(string $clause)
 * @method static ExhibitionQueryBuilder whereField(string $field, array|string|int|float $value)
 * @method static ExhibitionQueryBuilder whereFieldBetween(string $field, string|int|float|null $min, string|int|float|null $max)
 * @method static ExhibitionQueryBuilder updatedSince(DateTimeInterface|string $since)
 * @method static ExhibitionQueryBuilder updatedBefore(DateTimeInterface|string $before)
 * @method static ExhibitionQueryBuilder updatedBetween(DateTimeInterface|string $from, DateTimeInterface|string $to)
 * @method static ExhibitionQueryBuilder updatedWithin(DateInterval|string $window)
 * @method static ExhibitionQueryBuilder usedBy(string|int $groupId)
 * @method static ExhibitionQueryBuilder fresh()
 * @method static ExhibitionQueryBuilder keyword(string $keyword)
 * @method static ExhibitionQueryBuilder match(string $mode)
 * @method static ExhibitionQueryBuilder semantic(string $text)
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
 * @method static ExhibitionQueryBuilder aggregations(array $aggregations)
 * @method static ExhibitionQueryBuilder search(string $query)
 *
 * @see \Harvardartmuseums\HamAPI\Services\Builders\ExhibitionQueryBuilder
 */
class Exhibitions extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return ExhibitionQueryBuilder::class;
    }

    /**
     * Resolve a new instance of the query builder.
     */
    public static function getFacadeRoot()
    {
        return app(ExhibitionQueryBuilder::class);
    }

    /**
     * Create a new query builder instance.
     */
    public static function query(): ExhibitionQueryBuilder
    {
        return app(ExhibitionQueryBuilder::class);
    }
}