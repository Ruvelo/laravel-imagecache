<?php

declare(strict_types=1);

namespace Ruvelo\ImageCache\Tests;

use Intervention\Image\Facades\Image;
use Intervention\Image\ImageServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Ruvelo\ImageCache\ImageCacheServiceProvider;
use Ruvelo\ImageCache\Support\Intervention;

abstract class TestCase extends Orchestra
{
    protected const IMAGES = __DIR__.'/Fixtures/public/images';

    protected const UPLOAD = __DIR__.'/Fixtures/public/upload';

    protected function getPackageProviders($app): array
    {
        // With Intervention Image 2, its own provider runs too, as in an app.
        return Intervention::isV3()
            ? [ImageCacheServiceProvider::class]
            : [ImageServiceProvider::class, ImageCacheServiceProvider::class];
    }

    protected function getPackageAliases($app): array
    {
        return Intervention::isV3() ? [] : ['Image' => Image::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('imagecache.route', 'imagecache');
        $app['config']->set('imagecache.paths', [self::UPLOAD, self::IMAGES]);
        $app['config']->set('cache.default', 'array');
    }

    /** @return array{0: int, 1: int} */
    protected function dimensions(string $bytes): array
    {
        $size = getimagesizefromstring($bytes);
        $this->assertIsArray($size, 'Not an image');

        return [$size[0], $size[1]];
    }
}
