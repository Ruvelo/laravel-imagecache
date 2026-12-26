# Contributing to Laravel Image Cache

Thanks for helping! Bug reports, docs fixes and features are all welcome.

## Before you start

- **An image served wrong, or not at all:** [open an issue](https://github.com/Ruvelo/laravel-imagecache/issues/new) with the URL or the `ImageCache::cache()` call, the template, what you got, and your Laravel and Intervention Image versions.
- **Features:** open an issue first if it's more than a small change, so we can agree on the shape before you spend time on it.
- **Security issues:** don't open an issue. See [SECURITY.md](https://github.com/Ruvelo/.github/blob/main/SECURITY.md).

## Setup

You need PHP 8.3+ with GD and Imagick, and Composer. A fresh install runs the suite against Intervention Image 4; CI runs 2, 3 and 4. To run it against another locally: `composer require intervention/image:^2.7 --no-update && composer update` (don't commit that).

```bash
git clone https://github.com/<you>/laravel-imagecache && cd laravel-imagecache
composer install
composer check
```

`composer check` runs exactly what CI runs:

| Command | What it does |
|---|---|
| `composer test` | PHPUnit, through Orchestra Testbench |
| `composer lint` | Code style check (Laravel Pint) |
| `composer format` | Fix code style |
| `composer analyse` | Static analysis (PHPStan level 8 with Larastan) |

## Making a change

1. Branch from `main`.
2. Write a test that fails without your change. The images it uses are in `tests/Fixtures/public`; `TestCase::dimensions()` reads an image's width and height.
3. Keep intervention/imagecache's API working, on Intervention Image 2, 3 and 4: its config, route and class names are what apps moving over rely on. If a change alters what's served or cached, add it to the table in the README.
4. Run `composer format` and `composer check`.
5. Add a line under **Unreleased** in [CHANGELOG.md](CHANGELOG.md).
6. Open the pull request.

## Where things live

| Path | What |
|---|---|
| `src/ImageCacheServiceProvider.php` | Config, the route, and the Intervention Image 2 manager's `cache()` |
| `src/ImageCacheController.php` | The route: templates, `original`, `download`, the response |
| `src/ImageCache.php` | Records calls on an image, keys and caches the result |
| `src/ImageCacheManager.php` | `ImageCache::cache()` |
| `src/Support/` | Intervention Image 2, 3 and 4 differences, closure hashing, cache-key arguments |
| `src/Legacy/` | Classes that exist only with Intervention Image 2 |
| `src/Templates/` | `small`, `medium`, `large` |
| `src/LegacyAliases.php` | intervention/imagecache's class names |
