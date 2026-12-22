<?php

declare(strict_types=1);

namespace Ruvelo\ImageCache\Support;

use Closure;
use ReflectionFunction;

/**
 * A stable hash of what a closure does: its code and the values it uses.
 * Two closures with the same code and the same variables hash the same, in
 * any request, so a cached image is found again. Replaces opis/closure.
 *
 * @internal
 */
final class ClosureHasher
{
    /** @var array<string, list<string>> */
    private static array $files = [];

    public static function hash(Closure $closure): string
    {
        $reflection = new ReflectionFunction($closure);

        return md5(serialize([
            self::code($reflection),
            Arguments::sanitize($reflection->getStaticVariables()),
        ]));
    }

    private static function code(ReflectionFunction $reflection): string
    {
        $file = $reflection->getFileName();

        if ($file === false || ! is_file($file)) {
            return $reflection->getName();
        }

        self::$files[$file] ??= file($file) ?: [];

        $start = $reflection->getStartLine() ?: 1;
        $end = $reflection->getEndLine() ?: $start;

        return implode('', array_slice(self::$files[$file], $start - 1, $end - $start + 1));
    }
}
