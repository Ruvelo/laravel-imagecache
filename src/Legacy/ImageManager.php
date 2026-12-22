<?php

declare(strict_types=1);

namespace Ruvelo\ImageCache\Legacy;

use Closure;
use Ruvelo\ImageCache\ImageCache;

/**
 * Intervention Image 2's manager, with Image::cache() served by this package.
 * Only loaded with Intervention Image 2: the service provider puts it behind
 * the "image" binding, which Image 2's Image facade uses.
 */
class ImageManager extends \Intervention\Image\ImageManager
{
    /**
     * @param  int|null  $lifetime  Minutes; 5 when null
     */
    public function cache(Closure $callback, $lifetime = null, $returnObj = false)
    {
        $imagecache = new ImageCache($this);

        $callback($imagecache);

        return $imagecache->get($lifetime === null ? null : (int) $lifetime, (bool) $returnObj);
    }
}
