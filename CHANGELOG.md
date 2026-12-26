# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

## [1.2.1] - 2026-12-26

### Fixed

- `php artisan vendor:publish --provider="Intervention\Image\ImageServiceProviderLaravelRecent"`, as intervention/imagecache's docs have it, publishes `config/imagecache.php` again, with Intervention Image 2, 3 or 4. The README said it worked; it published nothing.

## [1.2.0] - 2026-12-26

### Fixed

- A template or closure ending with an encoder (`->toWebp()`, `->encode(new WebpEncoder)`) no longer throws on Intervention Image 3 and 4: the image is served in that format, and `returnObj` reads it back as an image.
- `'driver' => 'imagick'` (or `'GD'`, in any case) in `config/image.php` works on Image 3 and 4. Before, `imagick` matched PHP's own `Imagick` class and every image failed.
- `original` and `download` serve images only: any other file in `paths` (HTML, a PHP file) is a 404 instead of being served as itself from the app's origin. Every response carries `X-Content-Type-Options: nosniff`, and SVGs a `Content-Security-Policy` that blocks their scripts.
- `original` and `download` stream the file from disk with an `ETag` from its time and size and a `Last-Modified`, instead of reading and hashing it on every request.
- The route doesn't decode an image whose header declares more than `max_pixels` pixels (new, 100 million by default; `null` turns it off): a 404 instead of gigabytes of memory.
- The cache key counts the file's size with its modification time, so a rewrite in the same second is a new image, and `decodeSplFileInfo()` and `SplFileInfo` arguments count too. Existing cached images are made once more after upgrading.
- The same closure reading `$this` on two objects is two images, not one.
- A lifetime given as a string (`config('…')` from `.env`) works.
- A `paths` entry of `/` no longer serves nothing.

### Changed

- Docs: Intervention Image 4 named wherever 2 and 3 were, format-changing templates, the legacy `Intervention\Image\ImageCache` class, and the CONTRIBUTING setup.

## [1.1.0] - 2026-12-23

### Added

- Intervention Image 4 support (`^4.4`), next to 2 and 3. Nothing changes for apps on 2 or 3.
- With Image 4, a `read()` in an `ImageCache::cache()` closure, written for Image 3, is run as `decode()`, Image 4's name for it; `decode()` works too, and both count the file's modification time in the cache key.

## [1.0.0] - 2026-12-22

First release: intervention/imagecache's API, for Laravel 12 and 13 on PHP 8.3+, with Intervention Image 2 or 3.

### Added

- intervention/imagecache's API: the `imagecache` config (`route`, `paths`, `templates`, `lifetime`, `cache_driver`), the `/{route}/{template}/{filename}` route named `imagecache` with the `original` and `download` names, and the image cache with its `cache()` method.
- Its class names keep working: `Intervention\Image\ImageCacheController`, `CachedImage` and `Templates\Small`, `Medium` and `Large` answer as this package's classes.
- Intervention Image 3 support: templates can be closures, modifiers or classes with `apply()`, and the manager bound by `intervention/image-laravel` is used when there is one.
- The `ImageCache` facade, `ImageCache::cache($callback, $lifetime, $returnObj)`.
- `IMAGECACHE_STORE`, for the cache store.
- The `imagecache-config` publish tag.
- Guidelines for Laravel Boost.

### Changed, from intervention/imagecache

- Installs on Laravel 12 and 13.
- Closures in the cache key are hashed from their source and the values they capture, without `opis/closure`.
- The route serves a file only if it's really inside one of `paths`: names with `..` in them work, and symlinks out of `paths` don't.
- A file that can't be read as an image is a 404, not a 500.
- `If-None-Match` is read from the request, and the `ETag` is quoted.
- Download file names are quoted, with an ASCII fallback.
- With the database cache store, images are saved base64-encoded.
- The route is registered by this package's service provider, not by Intervention Image 2's.

### Removed

- The file cache used outside Laravel.
- `Image::cache()` through Intervention Image 2's facade on Laravel 13, where Laravel binds its own image manager to `image`. Use `ImageCache::cache()`.

[Unreleased]: https://github.com/Ruvelo/laravel-imagecache/compare/v1.2.1...HEAD
[1.2.1]: https://github.com/Ruvelo/laravel-imagecache/compare/v1.2.0...v1.2.1
[1.2.0]: https://github.com/Ruvelo/laravel-imagecache/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/Ruvelo/laravel-imagecache/releases/tag/v1.1.0
[1.0.0]: https://github.com/Ruvelo/laravel-imagecache/releases/tag/v1.0.0
