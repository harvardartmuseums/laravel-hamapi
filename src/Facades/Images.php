<?php

declare(strict_types=1);

namespace Harvardartmuseums\HamAPI\Facades;

use Harvardartmuseums\HamAPI\Services\Builders\ImageQueryBuilder;
use Illuminate\Support\Facades\Facade;

/**
 * @method static ImageQueryBuilder query()
 * @method static ImageQueryBuilder size(int $size)
 * @method static ImageQueryBuilder limit(int $limit)
 * @method static ImageQueryBuilder page(int $page)
 * @method static ImageQueryBuilder offset(int $offset)
 * @method static ImageQueryBuilder from(int $from)
 * @method static ImageQueryBuilder sort(string $sort)
 * @method static ImageQueryBuilder sortOrder(string $order)
 * @method static ImageQueryBuilder fields(array|string $fields)
 * @method static ImageQueryBuilder facets(array|string $facets, ?int $size = null)
 * @method static ImageQueryBuilder where(string $field, mixed $value)
 * @method static ImageQueryBuilder withParameters(array $parameters)
 * @method static ImageQueryBuilder whereQuery(string $clause)
 * @method static ImageQueryBuilder whereField(string $field, array|string|int|float $value)
 * @method static ImageQueryBuilder whereFieldBetween(string $field, string|int|float|null $min, string|int|float|null $max)
 * @method static ImageQueryBuilder updatedSince(DateTimeInterface|string $since)
 * @method static ImageQueryBuilder updatedBefore(DateTimeInterface|string $before)
 * @method static ImageQueryBuilder updatedBetween(DateTimeInterface|string $from, DateTimeInterface|string $to)
 * @method static ImageQueryBuilder updatedWithin(DateInterval|string $window)
 * @method static ImageQueryBuilder usedBy(string|int $groupId)
 * @method static ImageQueryBuilder fresh()
 * @method static ImageQueryBuilder keyword(string $keyword)
 * @method static ImageQueryBuilder match(string $mode)
 * @method static ImageQueryBuilder semantic(string $text)
 * @method static ImageQueryBuilder aggregations(array $aggregations)
 * @method static ImageQueryBuilder search(string $query)
 *
 * @mixin ImageQueryBuilder
 *
 * @see ImageQueryBuilder
 */
class Images extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return ImageQueryBuilder::class;
    }

    /**
     * Resolve a new instance of the query builder.
     */
    public static function getFacadeRoot()
    {
        return app(ImageQueryBuilder::class);
    }

    /**
     * Create a new query builder instance.
     */
    public static function query(): ImageQueryBuilder
    {
        return app(ImageQueryBuilder::class);
    }
}
