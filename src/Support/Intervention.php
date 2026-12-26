<?php

declare(strict_types=1);

namespace Ruvelo\ImageCache\Support;

use Intervention\Image\Drivers\Imagick\Driver;
use Intervention\Image\Filters\FilterInterface;
use Intervention\Image\Image;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\DataUriInterface;
use Intervention\Image\Interfaces\DriverInterface;
use Intervention\Image\Interfaces\EncodedImageInterface;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Interfaces\ModifierInterface;

/**
 * What differs between Intervention Image 2, 3 and 4, in one place.
 *
 * @internal
 */
final class Intervention
{
    /** Intervention Image 3 or later is installed. */
    public static function isV3(): bool
    {
        return interface_exists(ImageInterface::class);
    }

    /** Intervention Image 4 or later is installed: read() became decode(). */
    public static function isV4(): bool
    {
        return interface_exists(DataUriInterface::class);
    }

    /** The manager method that opens a file: make() in 2, read() in 3, decode() in 4. */
    public static function readMethod(): string
    {
        return match (true) {
            self::isV4() => 'decode',
            self::isV3() => 'read',
            default => 'make',
        };
    }

    /**
     * A recorded call as the installed version names it, so a callback
     * written for Intervention Image 3 ($image->read(...)) runs on 4.
     */
    public static function method(string $name): string
    {
        return $name === 'read' && self::isV4() ? 'decode' : $name;
    }

    /**
     * A new image manager, configured as the app configures Intervention.
     *
     * @param  array<string, mixed>  $config  config('image')
     */
    public static function manager(array $config = []): object
    {
        if (! self::isV3()) {
            return new ImageManager($config); // @phpstan-ignore argument.type (Intervention Image 2 takes its config)
        }

        $driver = $config['driver'] ?? null;

        // Names first: class_exists('imagick') is true (PHP's own Imagick class).
        $name = is_string($driver) ? strtolower($driver) : null;

        $driver = match (true) {
            $name === 'imagick' => Driver::class,
            $name === 'gd' => \Intervention\Image\Drivers\Gd\Driver::class,
            is_object($driver) && $driver instanceof DriverInterface => $driver,
            is_string($driver) && is_subclass_of($driver, DriverInterface::class) => $driver,
            extension_loaded('gd') => \Intervention\Image\Drivers\Gd\Driver::class,
            default => Driver::class,
        };

        return new ImageManager($driver, ...($config['options'] ?? []));
    }

    /**
     * The image's bytes: in the format it was read in, or the one a
     * template ended with (->toWebp(), ->encode(new WebpEncoder)).
     */
    public static function encode(object $image): string
    {
        if ($image instanceof ImageInterface) {
            return $image->encode()->toString();
        }

        if (interface_exists(EncodedImageInterface::class) && $image instanceof EncodedImageInterface) {
            return $image->toString();
        }

        /** @var Image $image */
        return $image->encoded !== '' && $image->encoded !== null ? (string) $image->encoded : (string) $image->encode(); // @phpstan-ignore property.notFound (Intervention Image 2's)
    }

    /**
     * Applies a template to the image, or to the ImageCache recording it.
     *
     * Closures get the image. Intervention 3 modifiers go through modify(),
     * Intervention 2 filters through filter(). Other objects with an apply()
     * method, such as the Small, Medium and Large templates, get the image.
     */
    public static function applyTemplate(object $image, mixed $template): mixed
    {
        return match (true) {
            $template instanceof \Closure => $template($image),
            interface_exists(ModifierInterface::class) && $template instanceof ModifierInterface => $image->modify($template), // @phpstan-ignore method.notFound (the image, or ImageCache recording it)
            interface_exists(FilterInterface::class) && $template instanceof FilterInterface => $image->filter($template), // @phpstan-ignore method.notFound
            is_object($template) && method_exists($template, 'apply') => $template->apply($image),
            is_object($template) && method_exists($template, 'applyFilter') => $template->applyFilter($image),
            default => throw new \InvalidArgumentException('An image cache template must be a closure, a modifier or a filter.'),
        };
    }
}
