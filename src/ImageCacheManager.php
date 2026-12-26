<?php

declare(strict_types=1);

namespace Ruvelo\ImageCache;

use Closure;
use Illuminate\Contracts\Foundation\Application;
use Intervention\Image\ImageManager;
use Ruvelo\ImageCache\Support\Intervention;

/**
 * Behind the ImageCache facade: Image::cache() from Intervention Image 2,
 * for Intervention Image 2, 3 and 4.
 */
class ImageCacheManager
{
    public function __construct(private Application $app) {}

    /**
     * Runs $callback on a recorder, then returns the image's bytes from the
     * cache, or makes them. With $returnObj, the image itself.
     *
     * @param  Closure(ImageCache): mixed  $callback
     * @param  int|null  $lifetime  Minutes; 5 when null
     */
    public function cache(Closure $callback, ?int $lifetime = null, bool $returnObj = false): mixed
    {
        $imagecache = $this->make();

        $callback($imagecache);

        return $imagecache->get($lifetime, $returnObj);
    }

    /** A new recorder on the app's image manager and the configured cache store. */
    public function make(): ImageCache
    {
        return new ImageCache($this->imageManager(), $this->app->make('cache')->store($this->app->make('config')->get('imagecache.cache_driver')));
    }

    /** The app's Intervention manager: intervention/image-laravel's when it's bound, else one from config('image'). */
    public function imageManager(): object
    {
        // intervention/image-laravel binds its manager as "image".
        if (Intervention::isV3() && $this->app->bound('image')) {
            $manager = $this->app->make('image');

            if ($manager instanceof ImageManager) {
                return $manager;
            }
        }

        return Intervention::manager((array) $this->app->make('config')->get('image', []));
    }
}
