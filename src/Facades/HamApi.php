<?php

declare(strict_types=1);

namespace Harvardartmuseums\HamAPI\Facades;

use Harvardartmuseums\HamAPI\Contracts\HamApiClientInterface;
use Illuminate\Support\Facades\Facade;

/**
 * Low-level client: methods return the raw API arrays. Use the query
 * builder facades (Objects, People, ...) for typed results.
 *
 * @mixin HamApiClientInterface
 *
 * @see HamApiClientInterface
 */
class HamApi extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return 'hamapi';
    }
}
