<?php

declare(strict_types=1);

namespace Harvardartmuseums\HamAPI\Services\Builders;

use Harvardartmuseums\HamAPI\DTOs\Person;
use Harvardartmuseums\HamAPI\Services\QueryBuilder;

/**
 * The /person endpoint has no filter parameters of its own, so these filters
 * are expressed as Lucene clauses in `q` (see QueryBuilder::whereField()).
 */
/**
 * @extends QueryBuilder<Person>
 */
class PersonQueryBuilder extends QueryBuilder
{
    protected string $endpoint = 'person';

    protected string $recordClass = Person::class;

    /**
     * Filter by person name (display name).
     */
    public function name(string $name): static
    {
        return $this->whereField('displayname', $name);
    }

    /**
     * Filter by display name.
     */
    public function displayName(string $displayName): static
    {
        return $this->whereField('displayname', $displayName);
    }

    /**
     * Filter by birth place.
     */
    public function birthPlace(string $birthPlace): static
    {
        return $this->whereField('birthplace', $birthPlace);
    }

    /**
     * Filter by death place.
     */
    public function deathPlace(string $deathPlace): static
    {
        return $this->whereField('deathplace', $deathPlace);
    }

    /**
     * Filter by role (e.g. "Artist").
     *
     * @param  string|array<string>  $role
     */
    public function role(string|array $role): static
    {
        return $this->whereField('roles.role', $role);
    }

    /**
     * Filter by gender.
     */
    public function gender(string $gender): static
    {
        return $this->whereField('gender', $gender);
    }

    /**
     * Filter by culture.
     *
     * @param  string|array<string>  $culture
     */
    public function culture(string|array $culture): static
    {
        return $this->whereField('culture', $culture);
    }

    /**
     * Filter by person ID.
     */
    public function personId(int $personId): static
    {
        return $this->where('id', $personId);
    }

    /**
     * Filter by object count range (inclusive).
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
     * People whose life dates overlap the given years.
     */
    public function dateRange(int $yearStart, int $yearEnd): static
    {
        return $this->whereFieldBetween('datebegin', null, $yearEnd)
            ->whereFieldBetween('dateend', $yearStart, null);
    }
}
