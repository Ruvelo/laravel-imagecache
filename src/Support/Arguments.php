<?php

declare(strict_types=1);

namespace Ruvelo\ImageCache\Support;

use Closure;
use Throwable;

/**
 * Turns the arguments of recorded image calls into something serialize()
 * takes, for the cache key: closures become their hash.
 *
 * @internal
 */
final class Arguments
{
    public static function sanitize(mixed $value): mixed
    {
        return match (true) {
            $value instanceof Closure => 'closure:'.ClosureHasher::hash($value),
            is_array($value) => array_map(self::sanitize(...), $value),
            is_object($value) => self::object($value),
            is_resource($value) => 'resource:'.get_resource_type($value),
            default => $value,
        };
    }

    private static function object(object $value): string
    {
        try {
            return $value::class.':'.md5(serialize($value));
        } catch (Throwable) {
            // Not serializable: its public state still tells two apart.
            return $value::class.':'.md5(serialize(self::sanitize(get_object_vars($value))));
        }
    }
}
