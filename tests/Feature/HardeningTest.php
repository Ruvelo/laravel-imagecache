<?php

declare(strict_types=1);

namespace Ruvelo\ImageCache\Tests\Feature;

use Intervention\Image\Encoders\PngEncoder;
use Intervention\Image\Interfaces\ImageInterface;
use Ruvelo\ImageCache\Facades\ImageCache;
use Ruvelo\ImageCache\Support\Intervention;
use Ruvelo\ImageCache\Tests\TestCase;

/**
 * Templates that change the format, drivers named as in an Image 2 config,
 * and what the route will and won't serve.
 */
class HardeningTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = sys_get_temp_dir().'/imagecache-'.uniqid();
        mkdir($this->dir);
        config(['imagecache.paths' => [self::UPLOAD, self::IMAGES, $this->dir]]);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir.'/*') ?: []);
        @rmdir($this->dir);

        parent::tearDown();
    }

    /** A closure that turns the photo into a PNG, on the installed version. */
    private function toPng(): \Closure
    {
        $open = Intervention::readMethod();
        $path = self::IMAGES.'/photo.jpg';

        return Intervention::isV3()
            ? fn ($image) => $image->{$open}($path)->encode(new PngEncoder)
            : fn ($image) => $image->{$open}($path)->encode('png');
    }

    public function test_a_template_ending_with_an_encoder_changes_the_format(): void
    {
        foreach (['made now', 'from the cache'] as $when) {
            $bytes = ImageCache::cache($this->toPng());
            $this->assertSame('image/png', getimagesizefromstring($bytes)['mime'] ?? null, $when);

            $image = ImageCache::cache($this->toPng(), 5, true);
            $this->assertSame(getimagesize(self::IMAGES.'/photo.jpg')[0], $image->width(), $when);
        }
    }

    public function test_a_route_template_ending_with_an_encoder(): void
    {
        $png = Intervention::isV3()
            ? fn ($image) => $image->scale(50)->encode(new PngEncoder)
            : fn ($image) => $image->widen(50)->encode('png');
        config(['imagecache.templates.png' => $png]);

        $this->get('/imagecache/png/photo.jpg')->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    public function test_drivers_named_as_in_an_image_2_config(): void
    {
        if (! Intervention::isV3()) {
            $this->markTestSkipped('Intervention Image 3 and 4 take a driver class.');
        }

        // Each opens an image: before, 'imagick' became new ImageManager(\Imagick::class) and threw.
        $names = extension_loaded('imagick') ? ['GD', 'gd', 'imagick', 'Imagick'] : ['GD', 'gd'];
        foreach ($names as $name) {
            $image = Intervention::manager(['driver' => $name])->{Intervention::readMethod()}(self::IMAGES.'/photo.jpg');
            $this->assertInstanceOf(ImageInterface::class, $image, $name);
        }
    }

    public function test_original_serves_images_only_and_never_sniffed(): void
    {
        file_put_contents($this->dir.'/page.html', '<html><script>alert(1)</script></html>');
        file_put_contents($this->dir.'/logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="1" height="1"><script>alert(1)</script></svg>');

        $this->get('/imagecache/original/page.html')->assertNotFound();
        $this->get('/imagecache/download/page.html')->assertNotFound();
        $this->get('/imagecache/original/notes.txt')->assertNotFound();

        $this->get('/imagecache/original/logo.svg')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'; sandbox");

        $this->get('/imagecache/small/photo.jpg')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_original_answers_a_304_without_reading_the_file(): void
    {
        $first = $this->get('/imagecache/original/photo.jpg')->assertOk()->assertHeader('Last-Modified');
        $this->assertSame(realpath(self::IMAGES.'/photo.jpg'), $first->baseResponse->getFile()->getRealPath()); // @phpstan-ignore method.notFound

        $this->get('/imagecache/original/photo.jpg', ['If-None-Match' => (string) $first->headers->get('ETag')])->assertStatus(304);
    }

    public function test_an_image_declaring_too_many_pixels_is_not_decoded(): void
    {
        config(['imagecache.max_pixels' => 1000]);
        $this->get('/imagecache/small/photo.jpg')->assertNotFound();

        config(['imagecache.max_pixels' => null]);
        $this->get('/imagecache/small/photo.jpg')->assertOk();
    }

    public function test_a_rewrite_in_the_same_second_is_a_new_image(): void
    {
        $path = $this->dir.'/same.jpg';
        $open = Intervention::readMethod();
        copy(self::IMAGES.'/photo.jpg', $path);
        touch($path, 1_800_000_000);

        $before = ImageCache::make();
        $before->{$open}($path);
        file_put_contents($path, file_get_contents(self::IMAGES.'/photo.jpg').'x');
        touch($path, 1_800_000_000);
        $after = ImageCache::make();
        $after->{$open}(new \SplFileInfo($path));

        $this->assertNotSame($before->checksum(), $after->checksum());
    }

    public function test_the_same_closure_on_two_objects_is_two_images(): void
    {
        $open = Intervention::readMethod();
        $keys = array_map(function (int $width) use ($open): string {
            $recorder = ImageCache::make();
            $recorder->{$open}(self::IMAGES.'/photo.jpg')->modify((new Sizer($width))->closure());

            return $recorder->checksum();
        }, [100, 200, 100]);

        $this->assertNotSame($keys[0], $keys[1]);
        $this->assertSame($keys[0], $keys[2]);
    }

    public function test_a_lifetime_read_from_config_as_a_string(): void
    {
        $open = Intervention::readMethod();

        $this->assertNotSame('', ImageCache::cache(fn ($image) => $image->{$open}(self::IMAGES.'/photo.jpg'), '10'));
    }
}

final class Sizer
{
    public function __construct(public int $width) {}

    public function closure(): \Closure
    {
        return fn ($image) => $image->resize($this->width);
    }
}
