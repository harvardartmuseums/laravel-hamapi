<?php

declare(strict_types=1);

namespace Harvardartmuseums\HamAPI\DTOs;

/**
 * A /publication record.
 *
 * @property-read int|null $id
 * @property-read int|null $publicationid
 * @property-read string|null $title
 * @property-read string|null $format
 * @property-read string|null $volumetitle
 * @property-read string|null $volumenumber
 * @property-read string|null $publicationplace
 * @property-read string|null $publicationdate
 * @property-read int|null $publicationyear
 * @property-read string|null $citation
 * @property-read string|null $description
 * @property-read string|null $shortdescription
 * @property-read int|null $temporalorder
 * @property-read int|null $objectcount
 * @property-read array<int, array<string, mixed>>|null $people
 * @property-read string|null $lastupdate
 */
class Publication extends Record
{
    /** People roles counted as authors. */
    public const AUTHOR_ROLES = ['Author', 'Editor', 'Contributor'];

    public function getDisplayTitle(): string
    {
        return $this->attributes['title'] ?? 'Untitled Publication';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAuthors(): array
    {
        return $this->peopleWithRole(self::AUTHOR_ROLES);
    }

    public function getPrimaryAuthor(): ?string
    {
        return $this->getAuthors()[0]['name'] ?? null;
    }

    /**
     * Authors joined for display: "A", "A and B" or "A, B, and C".
     */
    public function getAuthorsString(): string
    {
        $names = array_values(array_filter(array_map(fn ($a) => $a['name'] ?? null, $this->getAuthors())));

        return match (count($names)) {
            0 => '',
            1 => $names[0],
            2 => implode(' and ', $names),
            default => implode(', ', array_slice($names, 0, -1)).', and '.end($names),
        };
    }

    /**
     * Name of the person or organisation with the role "Publisher".
     */
    public function getPublisher(): ?string
    {
        return $this->peopleWithRole(['Publisher'])[0]['name'] ?? null;
    }

    public function isBook(): bool
    {
        return ($this->attributes['format'] ?? null) === 'Book';
    }

    public function isPeriodical(): bool
    {
        return ($this->attributes['format'] ?? null) === 'Periodical';
    }

    /**
     * The API's citation (HTML), or a basic one built from the record.
     */
    public function getFormattedCitation(): string
    {
        if (! empty($this->attributes['citation'])) {
            return $this->attributes['citation'];
        }

        $parts = array_filter([
            $this->getAuthorsString() ?: null,
            isset($this->attributes['title']) ? "<em>{$this->attributes['title']}</em>" : null,
            implode(': ', array_filter([$this->attributes['publicationplace'] ?? null, $this->getPublisher()])) ?: null,
            $this->attributes['publicationdate'] ?? $this->attributes['publicationyear'] ?? null,
        ]);

        return $parts === [] ? '' : implode('. ', $parts).'.';
    }
}
