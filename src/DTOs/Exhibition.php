<?php

declare(strict_types=1);

namespace Harvardartmuseums\HamAPI\DTOs;

use Illuminate\Support\Carbon;

/**
 * An /exhibition record.
 *
 * @property-read int|null $id
 * @property-read int|null $exhibitionid
 * @property-read string|null $title
 * @property-read string|null $begindate
 * @property-read string|null $enddate
 * @property-read int|null $temporalorder
 * @property-read string|null $url
 * @property-read string|null $description
 * @property-read string|null $shortdescription
 * @property-read string|null $htmldescription
 * @property-read string|null $primaryimageurl
 * @property-read array<string, mixed>|null $poster
 * @property-read array<int, array<string, mixed>>|null $images
 * @property-read array<int, array<string, mixed>>|null $people
 * @property-read array<int, array<string, mixed>>|null $venues
 * @property-read array<int, array<string, mixed>>|null $publications
 * @property-read string|null $lastupdate
 */
class Exhibition extends Record
{
    public function getDisplayTitle(): string
    {
        return $this->attributes['title'] ?? 'Untitled Exhibition';
    }

    public function getBeginDate(): ?Carbon
    {
        return $this->date('begindate');
    }

    public function getEndDate(): ?Carbon
    {
        return $this->date('enddate');
    }

    /**
     * Whether today falls between the begin and end dates (inclusive).
     */
    public function isCurrent(?Carbon $on = null): bool
    {
        $on = ($on ?? Carbon::now())->copy()->startOfDay();
        $begin = $this->getBeginDate();
        $end = $this->getEndDate();

        return $begin !== null && $begin->lte($on) && ($end === null || $end->gte($on));
    }

    public function isPast(?Carbon $on = null): bool
    {
        $end = $this->getEndDate();

        return $end !== null && $end->lt(($on ?? Carbon::now())->copy()->startOfDay());
    }

    public function isUpcoming(?Carbon $on = null): bool
    {
        $begin = $this->getBeginDate();

        return $begin !== null && $begin->gt(($on ?? Carbon::now())->copy()->startOfDay());
    }

    public function hasImage(): bool
    {
        return ! empty($this->attributes['primaryimageurl'])
            || ! empty($this->attributes['poster']['imageurl'])
            || ! empty($this->attributes['images']);
    }

    /**
     * Formatted date range, e.g. "September 6, 2011 – April 8, 2012".
     */
    public function getDateRange(): string
    {
        $begin = $this->getBeginDate();
        $end = $this->getEndDate();

        if ($begin === null) {
            return $end === null ? 'Dates TBD' : 'Through '.$end->format('F j, Y');
        }
        if ($end === null) {
            return 'Starting '.$begin->format('F j, Y');
        }
        if ($begin->year === $end->year) {
            if ($begin->month === $end->month) {
                return $begin->format('F j').'–'.$end->format('j, Y');
            }

            return $begin->format('F j').' – '.$end->format('F j, Y');
        }

        return $begin->format('F j, Y').' – '.$end->format('F j, Y');
    }

    /**
     * Name of the first venue, e.g. "Arthur M. Sackler Museum".
     */
    public function getPrimaryVenue(): ?string
    {
        return $this->get('venues.0.name');
    }

    /**
     * Whether any venue is a Harvard Art Museums venue.
     */
    public function isAtHam(): bool
    {
        foreach ($this->attributes['venues'] ?? [] as $venue) {
            if (! empty($venue['ishamvenue'])) {
                return true;
            }
        }

        return false;
    }

    private function date(string $field): ?Carbon
    {
        $value = $this->attributes[$field] ?? null;

        return is_string($value) && $value !== '' ? Carbon::parse($value)->startOfDay() : null;
    }
}
