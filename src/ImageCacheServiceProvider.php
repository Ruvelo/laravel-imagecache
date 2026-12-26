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

    /** Intervention Image 2's providers, which published intervention/imagecache's config. */
    private const LEGACY_PROVIDERS = [
        'Intervention\\Image\\ImageServiceProviderLaravelRecent',
        'Intervention\\Image\\ImageServiceProviderLaravel5',
    ];

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/imagecache.php', 'imagecache');

        $this->app->singleton(ImageCacheManager::class);
        $this->app->alias(ImageCacheManager::class, 'imagecache');

        // Intervention Image 2: its Image facade's manager gets cache().
        $this->app->extend('image', static function (mixed $manager): mixed {
            // Exactly Intervention's manager: not Laravel 13's, not one already wrapped.
            if (is_object($manager) && $manager::class === ImageManager::class
                && ! interface_exists(ImageInterface::class)) {
                return new Legacy\ImageManager($manager->config); // @phpstan-ignore property.notFound (Intervention Image 2's)
            }

            return $manager;
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $paths = [__DIR__.'/../config/imagecache.php' => config_path('imagecache.php')];

            $this->publishes($paths, ['imagecache-config', 'config']);

            // intervention/imagecache's docs publish with Intervention Image 2's
            // provider, which published this config: those names work too.
            foreach (self::LEGACY_PROVIDERS as $provider) {
                static::$publishes[$provider] = array_merge(static::$publishes[$provider] ?? [], $paths);
            }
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
