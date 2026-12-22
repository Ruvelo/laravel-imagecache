<?php

declare(strict_types=1);
use Ruvelo\ImageCache\Templates\Large;
use Ruvelo\ImageCache\Templates\Medium;
use Ruvelo\ImageCache\Templates\Small;

return [

    /*
     * The URL images are served under: with 'imagecache', an image is at
     * /imagecache/{template}/{filename}. Null turns the route off.
     */
    'route' => null,

    /*
     * Where the route looks for {filename}, in order. Nothing outside these
     * folders is served.
     */
    'paths' => [
        public_path('upload'),
        public_path('images'),
    ],

    /*
     * Template names for the route, each a closure that gets the image, an
     * Intervention modifier (3) or filter (2), or a class with apply($image).
     * "original" and "download" are reserved: they serve the file unchanged.
     */
    'templates' => [
        'small' => Small::class,
        'medium' => Medium::class,
        'large' => Large::class,
    ],

    /*
     * Minutes an image stays cached, and the browser's max-age.
     */
    'lifetime' => 43200,

    /*
     * The cache store from config/cache.php; null for the default store.
     */
    'cache_driver' => env('IMAGECACHE_STORE'),

];
