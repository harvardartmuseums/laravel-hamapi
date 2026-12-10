<?php

declare(strict_types=1);

namespace Harvardartmuseums\HamAPI\Services\Builders;

use Harvardartmuseums\HamAPI\DTOs\Publication;
use Harvardartmuseums\HamAPI\Services\QueryBuilder;

/**
 * @extends QueryBuilder<Publication>
 */
class PublicationQueryBuilder extends QueryBuilder
{
    protected string $endpoint = 'publication';

    protected string $recordClass = Publication::class;

    /**
     * Filter by title.
     */
    public function title(string $title): static
    {
        return $this->whereField('title', $title);
    }

    /**
     * Filter by publication type.
     */
    public function publicationType(string $type): static
    {
        return $this->whereField('format', $type);
    }

    /**
     * Filter by format.
     */
    public function format(string $format): static
    {
        return $this->whereField('format', $format);
    }

    /**
     * Filter by publication year.
     */
    public function year(int $year): static
    {
        return $this->whereField('publicationyear', $year);
    }

    /**
     * Filter by year range.
     */
    public function yearRange(int $startYear, int $endYear): static
    {
        return $this->whereFieldBetween('publicationyear', $startYear, $endYear);
    }

    /**
     * Filter by volume number.
     */
    public function volume(string $volume): static
    {
        return $this->whereField('volumetitle', $volume);
    }

    /**
     * Filter by citation.
     */
    public function citation(string $citation): static
    {
        return $this->whereField('citation', $citation);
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

    /**
     * Sort by temporal order.
     */
    public function temporalOrder(): static
    {
        return $this->sort('chronological');
    }
}
