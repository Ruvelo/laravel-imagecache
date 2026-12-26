<?php

declare(strict_types=1);

namespace Ruvelo\ImageCache\Tests\Feature;

use Illuminate\Support\ServiceProvider;
use Intervention\Image\Drivers\Imagick\Driver;
use Intervention\Image\Facades\Image;
use Intervention\Image\ImageManager;
use Ruvelo\ImageCache\Facades\ImageCache as ImageCacheFacade;
use Ruvelo\ImageCache\ImageCacheController;
use Ruvelo\ImageCache\ImageCacheManager;
use Ruvelo\ImageCache\Support\Intervention;
use Ruvelo\ImageCache\Templates\Large;
use Ruvelo\ImageCache\Templates\Medium;
use Ruvelo\ImageCache\Templates\Small;
use Ruvelo\ImageCache\Tests\TestCase;

class LegacyTest extends TestCase
{
    public function test_intervention_imagecache_names_are_this_package_s_classes(): void
    {
        $this->assertTrue(is_a('Intervention\Image\ImageCacheController', ImageCacheController::class, true));
        $this->assertTrue(is_a('Intervention\Image\Templates\Small', Small::class, true));
        $this->assertTrue(is_a('Intervention\Image\Templates\Medium', Medium::class, true));
        $this->assertTrue(is_a('Intervention\Image\Templates\Large', Large::class, true));
    }

    public function test_intervention_image_imagecache_is_left_undefined_on_purpose(): void
    {
        // Intervention Image 2's provider would load imagecache's old config file when it exists.
        $this->assertFalse(class_exists('Intervention\Image\ImageCache'));
    }

    public function test_the_config_publishes_with_intervention_image_2_s_provider_name(): void
    {
        $target = config_path('imagecache.php');

        foreach (['Intervention\Image\ImageServiceProviderLaravelRecent', 'Intervention\Image\ImageServiceProviderLaravel5', 'Ruvelo\ImageCache\ImageCacheServiceProvider'] as $provider) {
            $this->assertContains($target, ServiceProvider::pathsToPublish($provider), $provider);
        }

        try {
            $this->artisan('vendor:publish', ['--provider' => 'Intervention\Image\ImageServiceProviderLaravelRecent', '--force' => true])->assertSuccessful();
            $this->assertFileExists($target);
        } finally {
            @unlink($target);
        }
    }

    public function test_the_config_keys_and_defaults(): void
    {
        $this->assertSame(43200, config('imagecache.lifetime'));
        $this->assertSame(['small', 'medium', 'large'], array_keys(config('imagecache.templates')));
        $this->assertInstanceOf(ImageCacheManager::class, app('imagecache'));
    }

    public function test_intervention_image_2_image_cache_through_its_facade(): void
    {
        if (Intervention::isV3()) {
            $this->markTestSkipped('Intervention Image 2 only.');
        }

        if (class_exists('Illuminate\Image\ImageManager')) {
            $this->markTestSkipped('Laravel 13 binds its own image manager to "image".');
        }

        $path = self::IMAGES.'/photo.jpg';
        $data = Image::cache(fn ($image) => $image->make($path)->resize(100, 75), 10);

        $this->assertSame([100, 75], $this->dimensions($data));
        $this->assertInstanceOf('Intervention\Image\CachedImage', Image::cache(fn ($image) => $image->make($path)->resize(100, 75), 10, true));
    }

    public function test_intervention_image_2_cached_image_through_the_image_cache_facade(): void
    {
        if (Intervention::isV3()) {
            $this->markTestSkipped('Intervention Image 2 only.');
        }

        $path = self::IMAGES.'/photo.jpg';
        $image = ImageCacheFacade::cache(fn ($image) => $image->make($path)->resize(100, 75), 10, true);

        $this->assertInstanceOf('Intervention\Image\CachedImage', $image);
        $this->assertSame(100, $image->width());
    }

    public function test_laravel_s_own_image_manager_is_left_alone(): void
    {
        if (! class_exists('Illuminate\Image\ImageManager')) {
            $this->markTestSkipped('Laravel 13 only.');
        }

        $this->assertInstanceOf('Illuminate\Image\ImageManager', app('image'));
        $this->assertInstanceOf(ImageCacheManager::class, app('imagecache'));
    }

    public function test_intervention_image_laravel_s_manager_is_used_when_bound(): void
    {
        if (! Intervention::isV3()) {
            $this->markTestSkipped('Intervention Image 3 only.');
        }

        if (! extension_loaded('imagick')) {
            $this->markTestSkipped('Needs Imagick.');
        }

        $manager = method_exists(ImageManager::class, 'usingDriver') ? ImageManager::usingDriver(Driver::class) : ImageManager::imagick();
        $this->app->instance('image', $manager);

        $this->assertSame($manager, app(ImageCacheManager::class)->imageManager());
    }
}
