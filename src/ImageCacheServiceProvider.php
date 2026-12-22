<?php

declare(strict_types=1);

namespace Ruvelo\ImageCache;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;

class ImageCacheServiceProvider extends ServiceProvider
{
    /** The characters a {filename} may have, as intervention/imagecache allowed. */
    public const FILENAME_PATTERN = '[ \w\.\/\-\@\(\)\=]+';

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/imagecache.php', 'imagecache');

        $this->app->singleton(ImageCacheManager::class);
        $this->app->alias(ImageCacheManager::class, 'imagecache');

        // Intervention Image 2: its Image facade's manager gets cache().
        $this->app->extend('image', static function (mixed $manager): mixed {
            if ($manager instanceof ImageManager
                && ! interface_exists(ImageInterface::class)
                && ! $manager instanceof Legacy\ImageManager) { // @phpstan-ignore instanceof.alwaysFalse (Intervention Image 2)
                return new Legacy\ImageManager($manager->config); // @phpstan-ignore property.notFound (Intervention Image 2's)
            }

            return $manager;
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/imagecache.php' => config_path('imagecache.php'),
            ], ['imagecache-config', 'config']);
        }

        $this->registerRoute();
    }

    protected function registerRoute(): void
    {
        $prefix = $this->app->make('config')->get('imagecache.route');

        if (! is_string($prefix) || $prefix === '' || $this->app->routesAreCached()) {
            return;
        }

        Route::get(trim($prefix, '/').'/{template}/{filename}', [ImageCacheController::class, 'getResponse'])
            ->where('filename', self::FILENAME_PATTERN)
            ->name('imagecache');
    }
}
