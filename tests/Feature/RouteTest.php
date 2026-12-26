<?php

declare(strict_types=1);

namespace Ruvelo\ImageCache\Tests\Feature;

use Orchestra\Testbench\Attributes\DefineEnvironment;
use Ruvelo\ImageCache\Support\Intervention;
use Ruvelo\ImageCache\Tests\TestCase;

class RouteTest extends TestCase
{
    public function test_a_template_resizes_the_image(): void
    {
        foreach (['small' => [120, 90], 'medium' => [240, 180], 'large' => [480, 360]] as $template => $size) {
            $response = $this->get("/imagecache/{$template}/photo.jpg")->assertOk();

            $this->assertSame('image/jpeg', $response->headers->get('Content-Type'));
            $this->assertSame($size, $this->dimensions($response->getContent()), $template);
        }
    }

    public function test_files_in_subfolders_and_names_with_spaces_and_brackets(): void
    {
        $this->get('/imagecache/small/nested/logo.png')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get('/imagecache/small/avatar (1).png')->assertOk();
    }

    public function test_original_and_download_serve_the_file_unchanged(): void
    {
        // Streamed from disk, as it is.
        $original = $this->get('/imagecache/original/photo.jpg')->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->assertSame(realpath(self::IMAGES.'/photo.jpg'), $original->baseResponse->getFile()->getRealPath()); // @phpstan-ignore method.notFound

        $download = $this->get('/imagecache/download/photo.jpg')->assertOk();
        $this->assertSame('attachment; filename=photo.jpg', $download->headers->get('Content-Disposition'));
    }

    public function test_caching_headers_and_a_304_for_a_browser_that_has_it(): void
    {
        $first = $this->get('/imagecache/small/photo.jpg')->assertOk();

        $this->assertSame('max-age=2592000, public', $first->headers->get('Cache-Control'));
        $etag = (string) $first->headers->get('ETag');
        $this->assertSame('"'.md5($first->getContent()).'"', $etag);

        $again = $this->get('/imagecache/small/photo.jpg', ['If-None-Match' => $etag]);
        $again->assertStatus(304);
        $this->assertSame('', $again->getContent());
    }

    public function test_unknown_templates_and_missing_files_are_404(): void
    {
        $this->get('/imagecache/huge/photo.jpg')->assertNotFound();
        $this->get('/imagecache/small/missing.jpg')->assertNotFound();
        $this->get('/imagecache/small/notes.txt')->assertNotFound();
    }

    public function test_nothing_outside_the_paths_is_served(): void
    {
        foreach (['../secret.txt', '../../secret.txt', '....//secret.txt', 'nested/../../secret.txt'] as $name) {
            $this->get('/imagecache/original/'.$name)->assertNotFound();
        }
    }

    public function test_a_symlink_out_of_the_paths_is_not_followed(): void
    {
        $link = self::IMAGES.'/escape.txt';
        symlink(dirname(self::IMAGES, 2).'/secret.txt', $link);

        try {
            $this->get('/imagecache/original/escape.txt')->assertNotFound();
        } finally {
            unlink($link);
        }
    }

    public function test_names_with_two_dots_are_served(): void
    {
        $copy = self::IMAGES.'/photo..2.jpg';
        copy(self::IMAGES.'/photo.jpg', $copy);

        try {
            $this->get('/imagecache/small/photo..2.jpg')->assertOk();
        } finally {
            unlink($copy);
        }
    }

    public function test_the_route_is_named_as_before(): void
    {
        $this->assertSame('http://localhost/imagecache/small/photo.jpg', route('imagecache', ['template' => 'small', 'filename' => 'photo.jpg']));
    }

    protected function closureTemplate($app): void
    {
        $app['config']->set('imagecache.templates.square', fn ($image) => $image->{Intervention::isV3() ? 'cover' : 'fit'}(50, 50));
    }

    #[DefineEnvironment('closureTemplate')]
    public function test_a_closure_template(): void
    {
        $this->assertSame([50, 50], $this->dimensions($this->get('/imagecache/square/photo.jpg')->assertOk()->getContent()));
    }

    protected function legacyTemplate($app): void
    {
        $app['config']->set('imagecache.templates.small', 'Intervention\Image\Templates\Small');
    }

    #[DefineEnvironment('legacyTemplate')]
    public function test_a_published_config_naming_the_old_templates(): void
    {
        $this->assertSame([120, 90], $this->dimensions($this->get('/imagecache/small/photo.jpg')->assertOk()->getContent()));
    }
}
