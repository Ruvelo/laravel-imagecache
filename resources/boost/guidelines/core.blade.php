## ruvelo/laravel-imagecache

Resized images, made once and cached: a route `/{route}/{template}/{filename}` (named `imagecache`) and `ImageCache::cache()`. It replaces `intervention/imagecache`: same config and class names (`Intervention\Image\ImageCacheController`, `Intervention\Image\Templates\…` still resolve). Write new code against `Ruvelo\ImageCache\…`.

- Templates live in `config/imagecache.php` under `templates`: prefer a class with `apply($image)` (or an Intervention Image 3 or 4 modifier) over a closure, so `config:cache` keeps working. `original` and `download` are reserved.
- Link with `route('imagecache', ['template' => 'small', 'filename' => 'photos/beach.jpg'])`. Files are looked up in `paths`; nothing outside them is served.
- In code: `ImageCache::cache(fn ($image) => $image->read($path)->cover(300, 200), $minutes)` returns the encoded bytes; pass `true` third for an image object. Use `read()` with Intervention Image 3, `decode()` with 4 (`read()` still works there), `make()` with 2.
- On Laravel 13 the `Image` facade is Laravel's own image manager, not Intervention's: use `ImageCache::cache()`, not `Image::cache()`.

### Moving from intervention/imagecache

`composer remove intervention/imagecache && composer require ruvelo/laravel-imagecache`; nothing else changes.
