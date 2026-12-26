<p align="center">
  <a href="#moving-from-interventionimagecache"><strong>Moving from intervention/imagecache</strong></a> &nbsp;&nbsp;&nbsp;
  <a href="#usage"><strong>Usage</strong></a> &nbsp;&nbsp;&nbsp;
  <a href="CHANGELOG.md"><strong>Changelog</strong></a>
</p>

<p align="center">
  <a href="https://github.com/Ruvelo/laravel-imagecache/actions/workflows/tests.yml"><img src="https://github.com/Ruvelo/laravel-imagecache/actions/workflows/tests.yml/badge.svg" alt="Tests"></a>
  <img src="https://img.shields.io/badge/Laravel-12%20%7C%2013-3d4eff" alt="Laravel 12 | 13">
  <img src="https://img.shields.io/badge/PHP-8.3%2B-3d4eff" alt="PHP 8.3+">
  <img src="https://img.shields.io/badge/Intervention%20Image-2%20%7C%203%20%7C%204-3d4eff" alt="Intervention Image 2 | 3 | 4">
  <img src="https://img.shields.io/badge/PHPStan-level%208-3d4eff" alt="PHPStan level 8">
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-MIT-3d4eff" alt="MIT license"></a>
</p>

# Laravel Image Cache

Thumbnails on the fly, cached: `/imagecache/small/photos/beach.jpg` serves `public/images/photos/beach.jpg` resized by your `small` template, made once and then read from Laravel's cache. And `ImageCache::cache()` for the same in code. It's what `intervention/imagecache` does. That package was archived, and it stops at Laravel 10: it won't install on 11, 12 or 13. This one is for Laravel 12 and 13, works with Intervention Image 2, 3 or 4, and drops `opis/closure`.

Built to [the Ruvelo Five](https://ruvelo.github.io/#five): compact, correct, clear, complete, customisable.

## Quick start

```
composer require ruvelo/laravel-imagecache
php artisan vendor:publish --tag=imagecache-config
```

In `config/imagecache.php`, turn the route on:

```php
'route' => 'imagecache',
```

Then, for any image under `public/upload` or `public/images`:

```html
<img src="/imagecache/small/photos/beach.jpg">      <!-- 120×90 -->
<img src="/imagecache/large/photos/beach.jpg">      <!-- 480×360 -->
<img src="/imagecache/original/photos/beach.jpg">   <!-- unchanged -->
<a href="/imagecache/download/photos/beach.jpg">    <!-- as a download -->
```

Coming from intervention/imagecache? Swap the package; your config, route and templates keep working. See [Moving from intervention/imagecache](#moving-from-interventionimagecache).

## Usage

### Templates

A template is a name in `config/imagecache.php` and what to do to the image. Three ship with the package (`small`, `medium`, `large`: cropped to fill 120×90, 240×180 and 480×360). Add your own, as a closure or a class:

```php
'templates' => [
    'small' => Ruvelo\ImageCache\Templates\Small::class,
    'avatar' => fn ($image) => $image->cover(96, 96),       // Intervention Image 3
    'banner' => App\Images\Banner::class,
],
```

A class has an `apply($image)` method, or is an Intervention Image 3 modifier (`ModifierInterface`) or an Intervention Image 2 filter (`FilterInterface`):

```php
namespace App\Images;

class Banner
{
    public function apply($image)
    {
        return $image->cover(1200, 400)->sharpen(5);
    }
}
```

Closures in the config stop `php artisan config:cache`; classes don't.

`original` and `download` are reserved names: they serve the image as it is, streamed from disk. Only images: any other file in `paths` (an HTML page, a text file) is a 404, so nothing runs as a page from your domain. SVGs are sent with a `Content-Security-Policy` that blocks their scripts.

A template can change the format by ending with an encoder: `->toWebp(80)` or `->encode(new WebpEncoder(80))` on Image 3 and 4, `->encode('webp', 80)` on 2. The response's `Content-Type` follows.

### The route

`/{route}/{template}/{filename}`, named `imagecache`:

```php
route('imagecache', ['template' => 'small', 'filename' => 'photos/beach.jpg'])
```

`{filename}` is looked for in each of `paths`, in order, and subfolders work. Nothing outside those folders is served, `..` and symlinks included. An unknown template, a missing file or one that isn't an image is a 404, and so is an image whose header declares more than `max_pixels` pixels: a small file can claim a size that takes gigabytes to decode.

Responses carry `Cache-Control: max-age` (the `lifetime`, in seconds), `X-Content-Type-Options: nosniff` and an `ETag` (plus `Last-Modified` for `original` and `download`), so a browser asking again gets a `304 Not Modified`.

The route is registered when its value is a string. With `php artisan route:cache`, it's cached with your other routes.

### In code

```php
use Ruvelo\ImageCache\Facades\ImageCache;

$jpeg = ImageCache::cache(function ($image) {
    return $image->read(storage_path('app/photos/beach.jpg'))->cover(300, 200);
}, 60);                                                      // minutes

$image = ImageCache::cache(fn ($image) => $image->read($path)->scale(width: 800), 60, true);
```

The closure gets an image cache that records what you call on it: `read()` (`decode()` with Intervention Image 4, `make()` with 2) and any other image method. The calls, their arguments and the source file's modification time and size make the cache key, so changing the closure, the file or the size makes a new image. The first call does the work; the next ones read the encoded image from the cache. Pass `true` third to get an image object back instead of the bytes.

### Configuration

| Key | Default | |
|---|---|---|
| `route` | `null` | The URL prefix. `null` turns the route off |
| `paths` | `public/upload`, `public/images` | Where the route looks, in order |
| `templates` | `small`, `medium`, `large` | Template names: closures or classes |
| `lifetime` | `43200` (30 days) | Minutes an image stays cached, and the browser's max-age |
| `cache_driver` | `IMAGECACHE_STORE`, else the default store | The cache store, from `config/cache.php` |
| `max_pixels` | `100_000_000` | The largest image the route decodes (width × height); `null` for no limit |

Images go in Laravel's cache. A thumbnail is a few kilobytes to a few hundred, so a file, Redis or database store suits; with the database store they're saved base64-encoded, which every database takes.

### Intervention Image 2, 3 or 4

All three work, and the package follows whichever you have. With 3 or 4, templates get an `Intervention\Image\Interfaces\ImageInterface` (`cover()`, `scale()`), and the image manager is the one `intervention/image-laravel` binds when it's bound, or one made from `config/image.php` (`driver`: `gd`, `imagick` or a driver class; `options`): GD by default, Imagick when GD is missing. With 2, templates get an `Intervention\Image\Image` (`fit()`, `resize()`), and the manager is made from `config/image.php` as before.

Intervention Image 4 renamed `read()` to `decode()`. Code written for 3 keeps working: a `read()` in an `ImageCache::cache()` closure is run as `decode()`. Templates already get an opened image, so they don't change.

## Moving from intervention/imagecache

```
composer remove intervention/imagecache
composer require ruvelo/laravel-imagecache
```

That's all. A published `config/imagecache.php`, its route, the `imagecache` route name and the `Intervention\Image\…` class names (`ImageCacheController`, `CachedImage`, `Templates\Small`, `Medium`, `Large`) all keep working, so a config listing `'Intervention\Image\Templates\Small'` needs no edit. Nothing loads until an old name is used.

With Intervention Image 2 on Laravel 12, `Image::cache()` keeps working through Intervention's facade. On Laravel 13 that facade can't reach it: Laravel 13 ships its own image manager, bound to the same `image` name that the facade reads, and the package leaves Laravel's manager alone. Call `ImageCache::cache()` instead; it takes the same arguments.

### What changed, on purpose

| | intervention/imagecache | Now |
|---|---|---|
| Laravel 11, 12, 13 | Doesn't install (Laravel 10 at most, Carbon 2) | 12 and 13 |
| Intervention Image 3 and 4 | Not supported | Supported, as is 2 |
| Closures in the cache key | `opis/closure` serializes them | Hashed from their source and the values they capture: no dependency |
| `..` in a filename | Stripped, so `a..b.jpg` can't be served, and a symlink can lead out of `paths` | Allowed; a file is served only if it really is inside `paths` |
| A file that isn't an image | An exception, a 500; `original` served any file, HTML and PHP source included | A 404, for templates and `original` alike |
| A huge image | Decoded whatever its size | A 404 above `max_pixels` |
| `ETag` and `304` | Read from `$_SERVER`, the `ETag` unquoted | Read from the request, a standard quoted `ETag`, so it works under Octane too |
| Download file names | `filename=` as given: spaces and accents broke it | Quoted when needed, with an ASCII fallback and the UTF-8 `filename*` |
| The database cache store | Images saved as binary in its text column, which databases can refuse | Saved base64-encoded |
| The route | Registered by Intervention Image 2's service provider | Registered by this package's, with Image 2, 3 or 4 |
| Publishing the config | `php artisan vendor:publish --provider="Intervention\Image\ImageServiceProviderLaravelRecent"` (Intervention Image 2's provider) | That still works, with any Intervention Image version; so do `--tag=imagecache-config` and `--provider="Ruvelo\ImageCache\ImageCacheServiceProvider"` |
| Outside Laravel | A file cache under `vendor/` | Not supported: it's a Laravel package |
| `Intervention\Image\ImageCache` | The class Image 2's `ImageManager::cache()` and `ImageManagerStatic::cache()` look for | Left undefined, so Laravel 13's own image manager is never touched: call `ImageCache::cache()` (or type-hint `Ruvelo\ImageCache\ImageCache` in a closure) instead |
| PHP | 7.2+ | 8.3+ |

## Laravel Boost

The package ships guidelines for [Laravel Boost](https://github.com/laravel/boost), so AI coding assistants in your project know about the templates and the route. Run `php artisan boost:install` after installing.

## Requirements

- PHP 8.3+, with GD or Imagick
- Laravel 12 or 13
- Intervention Image 2.7+, 3.1+ or 4.4+

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Run `composer check` before sending a pull request.

## Credits

- [François Bultez](https://github.com/francoisbultez)
- The API is [intervention/imagecache](https://github.com/Intervention/imagecache)'s, by Oliver Vogel, MIT licensed.
- Image processing is [Intervention Image](https://image.intervention.io)'s.

## License

MIT, as the original. See [LICENSE](LICENSE) and [NOTICE](NOTICE).
