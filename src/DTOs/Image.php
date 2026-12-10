<?php

declare(strict_types=1);

namespace Harvardartmuseums\HamAPI\DTOs;

/**
 * An /image record.
 *
 * @property-read int|null $id
 * @property-read int|null $imageid
 * @property-read string|null $baseimageurl
 * @property-read string|null $iiifbaseuri
 * @property-read string|null $alttext
 * @property-read string|null $caption
 * @property-read string|null $description
 * @property-read array<int, array<string, mixed>>|null $descriptions
 * @property-read string|null $renditionnumber
 * @property-read string|null $format
 * @property-read int|null $width
 * @property-read int|null $height
 * @property-read string|null $copyright
 * @property-read string|null $lastupdate
 */
class Image extends Record
{
    /**
     * Best available description: the curated one, then the first generated one.
     */
    public function getDescription(): ?string
    {
        return $this->attributes['description']
            ?? $this->get('descriptions.0.text');
    }

    /**
     * A IIIF Image API URL, when the record has a `iiifbaseuri`.
     *
     * @param  string  $size  IIIF size, e.g. "full", "max", "800,", "!400,400"
     */
    public function getIiifUrl(string $size = 'max', string $region = 'full'): ?string
    {
        $base = $this->attributes['iiifbaseuri'] ?? null;

        return $base ? rtrim($base, '/')."/{$region}/{$size}/0/default.jpg" : null;
    }

    /**
     * Base image URL with an optional width/height limit (?width=/?height=).
     */
    public function getUrl(?int $width = null, ?int $height = null): ?string
    {
        $url = $this->attributes['baseimageurl'] ?? null;
        if (! $url) {
            return null;
        }

        $query = array_filter(['width' => $width, 'height' => $height]);

        return $query === [] ? $url : $url.(str_contains($url, '?') ? '&' : '?').http_build_query($query);
    }
}
