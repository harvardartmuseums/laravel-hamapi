<?php

declare(strict_types=1);

namespace Harvardartmuseums\HamAPI\DTOs;

/**
 * An /object record.
 *
 * @property-read int|null $id
 * @property-read int|null $objectid
 * @property-read string|null $objectnumber
 * @property-read string|null $title
 * @property-read string|null $dated
 * @property-read int|null $datebegin
 * @property-read int|null $dateend
 * @property-read string|null $classification
 * @property-read string|null $culture
 * @property-read string|null $medium
 * @property-read string|null $technique
 * @property-read string|null $department
 * @property-read string|null $division
 * @property-read string|null $creditline
 * @property-read string|null $description
 * @property-read string|null $provenance
 * @property-read string|null $commentary
 * @property-read string|null $labeltext
 * @property-read string|null $url
 * @property-read string|null $primaryimageurl
 * @property-read int|null $imagecount
 * @property-read int|null $accesslevel
 * @property-read int|null $imagepermissionlevel
 * @property-read array<int, array<string, mixed>>|null $images
 * @property-read array<int, array<string, mixed>>|null $people
 * @property-read array<int, array<string, mixed>>|null $colors
 * @property-read array<string, mixed>|null $gallery
 * @property-read string|null $lastupdate
 */
class ArtObject extends Record
{
    public function getDisplayTitle(): string
    {
        return $this->attributes['title'] ?? 'Untitled';
    }

    public function hasImage(): bool
    {
        return ! empty($this->attributes['primaryimageurl']) || ! empty($this->attributes['images']);
    }

    /**
     * Whether the object is currently installed in a gallery.
     */
    public function isOnView(): bool
    {
        return ! empty($this->attributes['gallery']);
    }

    /**
     * People credited with the role "Artist".
     *
     * @return array<int, array<string, mixed>>
     */
    public function getArtists(): array
    {
        return $this->peopleWithRole(['Artist']);
    }

    public function getPrimaryArtist(): ?string
    {
        $artist = $this->getArtists()[0] ?? null;

        return $artist['displayname'] ?? $artist['name'] ?? null;
    }
}
