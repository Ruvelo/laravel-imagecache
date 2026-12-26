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
     * Intervention modifier (3 and 4) or filter (2), or a class with apply($image).
     * "original" and "download" are reserved: they serve the image unchanged.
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
     * The largest image the route will decode, in pixels (width × height),
     * read from the file's header first. A small file can declare a huge
     * image that takes gigabytes to decode; above this it's a 404. Null
     * turns the check off.
     */
    'max_pixels' => 100_000_000,

    /*
     * The cache store from config/cache.php; null for the default store.
     */
    'cache_driver' => env('IMAGECACHE_STORE'),

];
