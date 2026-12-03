<?php

declare(strict_types=1);

namespace Harvardartmuseums\HamAPI\DTOs;

/**
 * A /person record.
 *
 * @property-read int|null $id
 * @property-read int|null $personid
 * @property-read string|null $displayname
 * @property-read string|null $alphasort
 * @property-read string|null $displaydate
 * @property-read int|null $datebegin
 * @property-read int|null $dateend
 * @property-read string|null $culture
 * @property-read string|null $gender
 * @property-read string|null $birthplace
 * @property-read string|null $deathplace
 * @property-read string|null $url
 * @property-read int|null $objectcount
 * @property-read array<int, array<string, mixed>>|null $names
 * @property-read array<int, array<string, mixed>>|null $roles
 * @property-read string|null $lastupdate
 */
class Person extends Record
{
    public function getDisplayName(): string
    {
        return $this->attributes['displayname'] ?? $this->attributes['name'] ?? 'Unknown';
    }

    /**
     * Role names this person holds (e.g. "Artist", "Author").
     *
     * @return array<int, string>
     */
    public function getRoles(): array
    {
        $roles = $this->attributes['roles'] ?? [];

        return array_values(array_filter(array_map(
            fn ($role) => is_array($role) ? ($role['role'] ?? null) : $role,
            is_array($roles) ? $roles : []
        ), 'is_string'));
    }

    public function hasRole(string $role): bool
    {
        return in_array($role, $this->getRoles(), true);
    }

    public function isArtist(): bool
    {
        return $this->hasRole('Artist');
    }

    /**
     * Life dates for display, e.g. "1840 - 1926", "b. 1950" or null.
     * A year of 0 means unknown in the API.
     */
    public function getLifeDates(): ?string
    {
        if (! empty($this->attributes['displaydate'])) {
            return $this->attributes['displaydate'];
        }

        $begin = $this->attributes['datebegin'] ?? null;
        $end = $this->attributes['dateend'] ?? null;

        return match (true) {
            (bool) $begin && (bool) $end => "{$begin}-{$end}",
            (bool) $begin => "b. {$begin}",
            (bool) $end => "d. {$end}",
            default => null,
        };
    }
}
