<?php

declare(strict_types=1);

namespace Harvardartmuseums\HamAPI\Facades;

use Harvardartmuseums\HamAPI\DTOs\ApiResponse;
use Harvardartmuseums\HamAPI\DTOs\Record;
use Harvardartmuseums\HamAPI\DTOs\SimilarResults;
use Harvardartmuseums\HamAPI\Services\Builders\ObjectQueryBuilder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\LazyCollection;

/**
 * @method static ObjectQueryBuilder query()
 * @method static ObjectQueryBuilder classification(array|string $classification)
 * @method static ObjectQueryBuilder gallery(array|string|int $gallery)
 * @method static ObjectQueryBuilder century(array|string $century)
 * @method static ObjectQueryBuilder culture(array|string $culture)
 * @method static ObjectQueryBuilder person(array|string|int $person)
 * @method static ObjectQueryBuilder exhibition(string|int $exhibitionId)
 * @method static ObjectQueryBuilder group(string $group)
 * @method static ObjectQueryBuilder exactTitle(string $title)
 * @method static ObjectQueryBuilder objectNumber(string $objectNumber)
 * @method static ObjectQueryBuilder technique(array|string $technique)
 * @method static ObjectQueryBuilder medium(array|string $medium)
 * @method static ObjectQueryBuilder place(array|string $place)
 * @method static ObjectQueryBuilder worktype(array|string $worktype)
 * @method static ObjectQueryBuilder color(array|string $color)
 * @method static ObjectQueryBuilder period(array|string $period)
 * @method static ObjectQueryBuilder relatedTo(string $objectId)
 * @method static ObjectQueryBuilder onView(bool $onView = true)
 * @method static ObjectQueryBuilder hasImage(bool $hasImage = true)
 * @method static ObjectQueryBuilder dateRange(int $yearStart, int $yearEnd)
 * @method static ObjectQueryBuilder accessionYear(int $year)
 * @method static ObjectQueryBuilder verificationLevel(array|string $level)
 * @method static ObjectQueryBuilder department(array|string $department)
 * @method static ObjectQueryBuilder division(array|string $division)
 * @method static ObjectQueryBuilder custom(array $custom)
 * @method static ObjectQueryBuilder size(int $size)
 * @method static ObjectQueryBuilder limit(int $limit)
 * @method static ObjectQueryBuilder page(int $page)
 * @method static ObjectQueryBuilder offset(int $offset)
 * @method static ObjectQueryBuilder from(int $from)
 * @method static ObjectQueryBuilder sort(string $sort)
 * @method static ObjectQueryBuilder sortOrder(string $order)
 * @method static ObjectQueryBuilder fields(array|string $fields)
 * @method static ObjectQueryBuilder facets(array|string $facets, ?int $size = null)
 * @method static ObjectQueryBuilder where(string $field, mixed $value)
 * @method static ObjectQueryBuilder withParameters(array $parameters)
 * @method static ObjectQueryBuilder whereQuery(string $clause)
 * @method static ObjectQueryBuilder whereField(string $field, array|string|int|float $value)
 * @method static ObjectQueryBuilder whereFieldBetween(string $field, string|int|float|null $min, string|int|float|null $max)
 * @method static ObjectQueryBuilder updatedSince(DateTimeInterface|string $since)
 * @method static ObjectQueryBuilder updatedBefore(DateTimeInterface|string $before)
 * @method static ObjectQueryBuilder updatedBetween(DateTimeInterface|string $from, DateTimeInterface|string $to)
 * @method static ObjectQueryBuilder updatedWithin(DateInterval|string $window)
 * @method static ObjectQueryBuilder usedBy(string|int $groupId)
 * @method static ObjectQueryBuilder fresh()
 * @method static ObjectQueryBuilder keyword(string $keyword)
 * @method static ObjectQueryBuilder match(string $mode)
 * @method static ObjectQueryBuilder semantic(string $text)
 * @method static SimilarResults similar(string|int $id)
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
 * @method static ObjectQueryBuilder aggregations(array $aggregations)
 * @method static ObjectQueryBuilder search(string $query)
 *
 * @see \Harvardartmuseums\HamAPI\Services\Builders\ObjectQueryBuilder
 */
class Objects extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return ObjectQueryBuilder::class;
    }

    /**
     * Resolve a new instance of the query builder.
     */
    public static function getFacadeRoot()
    {
        return app(ObjectQueryBuilder::class);
    }

    /**
     * Create a new query builder instance.
     */
    public static function query(): ObjectQueryBuilder
    {
        return app(ObjectQueryBuilder::class);
    }
}