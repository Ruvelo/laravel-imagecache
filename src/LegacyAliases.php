<?php

declare(strict_types=1);

namespace Ruvelo\ImageCache;

use Intervention\Image\Interfaces\ImageInterface;

/**
 * Answers for intervention/imagecache's class names, so code written for it
 * runs unchanged: config files naming Intervention\Image\Templates\Small, and
 * controllers extending Intervention\Image\ImageCacheController.
 *
 * Intervention\Image\ImageCache itself is left unanswered on purpose: when it
 * exists, Intervention Image 2's provider loads imagecache's config from
 * vendor/intervention/imagecache, which is gone, and the app stops. Image::cache()
 * works without it: see Legacy\ImageManager.
 *
 * Registered by Composer's autoloader. Lazy: nothing loads until an old name
 * is used. composer.json conflicts with the old package, so the names are
 * free.
 *
 * @internal
 */
final class LegacyAliases
{
    private const NAMESPACE = 'intervention\\image\\';

    /** @var array<string, class-string> Lower-case name, after the namespace => class */
    private const CLASSES = [
        'imagecachecontroller' => ImageCacheController::class,
        'cachedimage' => Legacy\CachedImage::class,
        'templates\\small' => Templates\Small::class,
        'templates\\medium' => Templates\Medium::class,
        'templates\\large' => Templates\Large::class,
    ];

    private static bool $registered = false;

    public static function register(): void
    {
        if (self::$registered) {
            return;
        }

        self::$registered = true;

        spl_autoload_register(static function (string $class): void {
            $name = strtolower(ltrim($class, '\\'));

            if (! str_starts_with($name, self::NAMESPACE)) {
                return;
            }

            $name = substr($name, strlen(self::NAMESPACE));
            $target = self::CLASSES[$name] ?? null;

            // CachedImage extends Intervention Image 2's Image, final in 3.
            if ($target === Legacy\CachedImage::class && interface_exists(ImageInterface::class)) {
                return;
            }

            if ($target !== null) {
                class_alias($target, $class);
            }
        });
    }
}
