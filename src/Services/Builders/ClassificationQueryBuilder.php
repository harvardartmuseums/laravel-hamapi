<?php

declare(strict_types=1);

namespace Harvardartmuseums\HamAPI\Services\Builders;

use Harvardartmuseums\HamAPI\Services\QueryBuilder;

class ClassificationQueryBuilder extends QueryBuilder
{
    protected string $endpoint = 'classification';

    /**
     * Filter by classification name.
     */
    public function name(string $name): static
    {
        return $this->whereField('name', $name);
    }

    /**
     * Filter by object count range.
     */
    public function objectCountRange(int $min, int $max): static
    {
        return $this->whereFieldBetween('objectcount', $min, $max);
    }

    /**
     * Filter by minimum object count.
     */
    public function minObjectCount(int $count): static
    {
        return $this->whereFieldBetween('objectcount', $count, null);
    }
}
