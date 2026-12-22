<?php

declare(strict_types=1);

namespace Ruvelo\ImageCache\Tests\Feature;

use Illuminate\Support\Facades\Route;
use Ruvelo\ImageCache\Tests\TestCase;

class NoRouteTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('imagecache.route', null);
    }

    public function test_no_route_unless_configured(): void
    {
        $this->assertFalse(Route::has('imagecache'));
        $this->get('/imagecache/small/photo.jpg')->assertNotFound();
    }
}
