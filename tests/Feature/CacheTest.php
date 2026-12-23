<?php

declare(strict_types=1);

namespace Ruvelo\ImageCache\Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Ruvelo\ImageCache\Facades\ImageCache;
use Ruvelo\ImageCache\ImageCacheManager;
use Ruvelo\ImageCache\Support\Intervention;
use Ruvelo\ImageCache\Tests\TestCase;

class CacheTest extends TestCase
{
    private function open(): string
    {
        return Intervention::readMethod();
    }

    private function scale(): string
    {
        return Intervention::isV3() ? 'scale' : 'widen';
    }

    public function test_the_second_call_comes_from_the_cache(): void
    {
        $path = self::IMAGES.'/photo.jpg';
        [$open, $scale] = [$this->open(), $this->scale()];

        $first = ImageCache::cache(fn ($image) => $image->{$open}($path)->{$scale}(100));
        $this->assertSame([100, 75], $this->dimensions($first));

        // Swap the stored bytes: the next call returns them, so it didn't redo the work.
        $recorder = ImageCache::make();
        $recorder->{$open}($path)->{$scale}(100);
        $key = $recorder->checksum();
        $this->assertSame($first, Cache::get($key));
        Cache::put($key, 'from the cache', 60);

        $this->assertSame('from the cache', ImageCache::cache(fn ($image) => $image->{$open}($path)->{$scale}(100)));
    }

    public function test_code_written_for_image_3_runs_on_image_4(): void
    {
        if (! Intervention::isV4()) {
            $this->markTestSkipped('Intervention Image 4 only.');
        }

        // read() was renamed decode() in 4: the recorded call is replayed as decode().
        $made = ImageCache::cache(fn ($image) => $image->read(self::IMAGES.'/photo.jpg')->scale(100));

        $this->assertSame([100, 75], $this->dimensions($made));
    }

    public function test_different_calls_or_arguments_are_different_images(): void
    {
        $path = self::IMAGES.'/photo.jpg';
        [$open, $scale] = [$this->open(), $this->scale()];

        $a = ImageCache::make();
        $a->{$open}($path)->{$scale}(100);
        $b = ImageCache::make();
        $b->{$open}($path)->{$scale}(101);
        $c = ImageCache::make();
        $c->{$open}($path)->{$scale}(100);

        $this->assertNotSame($a->checksum(), $b->checksum());
        $this->assertSame($a->checksum(), $c->checksum());
    }

    public function test_a_changed_file_is_a_new_image(): void
    {
        $path = sys_get_temp_dir().'/imagecache-'.uniqid().'.jpg';
        copy(self::IMAGES.'/photo.jpg', $path);
        $open = $this->open();

        try {
            $before = ImageCache::make();
            $before->{$open}($path);
            touch($path, time() + 60);
            clearstatcache();
            $after = ImageCache::make();
            $after->{$open}($path);

            $this->assertNotSame($before->checksum(), $after->checksum());
        } finally {
            @unlink($path);
        }
    }

    public function test_closures_hash_by_their_code_and_the_values_they_use(): void
    {
        $path = self::IMAGES.'/photo.jpg';
        $open = $this->open();
        $keys = [];

        foreach ([100, 100, 200] as $width) {
            $recorder = ImageCache::make();
            $recorder->{$open}($path)->modify(fn ($image) => $image->resize($width));
            $keys[] = $recorder->checksum();
        }

        $this->assertSame($keys[0], $keys[1]);
        $this->assertNotSame($keys[0], $keys[2]);
    }

    public function test_lifetime_in_minutes(): void
    {
        $path = self::IMAGES.'/photo.jpg';
        $open = $this->open();

        ImageCache::cache(fn ($image) => $image->{$open}($path), 1);
        $this->travel(2)->minutes();

        $recorder = ImageCache::make();
        $recorder->{$open}($path);
        $this->assertNull(Cache::get($recorder->checksum()));
    }

    public function test_return_obj_gives_the_image(): void
    {
        $path = self::IMAGES.'/photo.jpg';
        [$open, $scale] = [$this->open(), $this->scale()];

        foreach (['made now', 'from the cache'] as $when) {
            $image = ImageCache::cache(fn ($image) => $image->{$open}($path)->{$scale}(100), 5, true);

            $this->assertSame(100, $image->width(), $when);

            if (! Intervention::isV3()) {
                $this->assertNotSame('', $image->cachekey, $when);
            }
        }
    }

    public function test_the_database_store_keeps_images_intact(): void
    {
        config(['database.default' => 'testing', 'imagecache.cache_driver' => 'database']);
        Schema::create('cache', function ($table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration');
        });
        $path = self::IMAGES.'/nested/logo.png';
        $open = $this->open();

        $made = ImageCache::cache(fn ($image) => $image->{$open}($path));
        app()->forgetInstance(ImageCacheManager::class);
        $read = ImageCache::cache(fn ($image) => $image->{$open}($path));

        $this->assertSame($made, $read);
        $this->assertSame([400, 300], $this->dimensions($read));
    }

    public function test_a_store_of_its_own(): void
    {
        config(['cache.stores.images' => ['driver' => 'array'], 'imagecache.cache_driver' => 'images']);
        $path = self::IMAGES.'/photo.jpg';
        $open = $this->open();

        ImageCache::cache(fn ($image) => $image->{$open}($path));

        $recorder = ImageCache::make();
        $recorder->{$open}($path);
        $this->assertNotNull(Cache::store('images')->get($recorder->checksum()));
        $this->assertNull(Cache::store('array')->get($recorder->checksum()));
    }
}
