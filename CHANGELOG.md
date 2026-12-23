# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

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

[Unreleased]: https://github.com/Ruvelo/laravel-imagecache/compare/v1.1.0...HEAD
[1.1.0]: https://github.com/Ruvelo/laravel-imagecache/releases/tag/v1.1.0
[1.0.0]: https://github.com/Ruvelo/laravel-imagecache/releases/tag/v1.0.0
