<?php

declare(strict_types=1);

namespace Harvardartmuseums\HamAPI\Services\Builders;

use Harvardartmuseums\HamAPI\DTOs\Image;
use Harvardartmuseums\HamAPI\Services\QueryBuilder;

/**
 * Query builder for /image.
 *
 * Supports keyword(), semantic() (natural-language search over generated
 * image descriptions) and similar() with the semantic, perceptual and color
 * signals.
 *
 * @extends QueryBuilder<Image>
 */
class ImageQueryBuilder extends QueryBuilder
{
    protected string $endpoint = 'image';

    protected string $recordClass = Image::class;
}
