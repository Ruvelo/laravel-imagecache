<?php

declare(strict_types=1);

namespace Ruvelo\ImageCache\Facades;

use Illuminate\Support\Facades\Facade;
use Ruvelo\ImageCache\ImageCacheManager;

/**
 * @method static mixed cache(\Closure $callback, ?int $lifetime = null, bool $returnObj = false)
 * @method static \Ruvelo\ImageCache\ImageCache make()
 * @method static object imageManager()
 *
 * @see ImageCacheManager
 */
class ImageCache extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return ImageCacheManager::class;
    }
}
