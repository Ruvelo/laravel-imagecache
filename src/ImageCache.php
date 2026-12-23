<?php

declare(strict_types=1);

namespace Ruvelo\ImageCache;

use Illuminate\Cache\DatabaseStore;
use Illuminate\Contracts\Cache\Repository;
use Intervention\Image\Image;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;
use Ruvelo\ImageCache\Legacy\CachedImage;
use Ruvelo\ImageCache\Support\Arguments;
use Ruvelo\ImageCache\Support\Intervention;

/**
 * Records the calls made on an image manager and its image, and serves the
 * result from the cache when the same calls (on the same file, unchanged)
 * were made before. intervention/imagecache's class, for Intervention Image 2
 * and 3:
 *
 *     ImageCache::cache(fn ($image) => $image->read('photos/a.jpg')->scale(300), 10);
 *
 * Every method it doesn't have is recorded, so the closure writes the calls
 * it would write on the manager.
 *
 * @mixin ImageManager
 */
class ImageCache
{
    /** Minutes an image stays cached when get() is given none. */
    public int $lifetime = 5;

    /** @var list<array{name: string, arguments: array<int|string, mixed>}> */
    public array $calls = [];

    /** @var array<string, mixed> */
    public array $properties = [];

    public mixed $image = null;

    public object $manager;

    public Repository $cache;

    private const BASE64 = 'base64:';

    public function __construct(?object $manager = null, ?Repository $cache = null)
    {
        $this->manager = $manager ?? Intervention::manager((array) (function_exists('config') ? config('image', []) : []));
        $this->cache = $cache ?? app('cache')->store(config('imagecache.cache_driver'));
    }

    /**
     * @param  array<int|string, mixed>  $arguments
     */
    public function __call(string $name, array $arguments): static
    {
        if (in_array($name, ['make', 'read', 'decode', 'decodePath'], true) && isset($arguments[0]) && $this->isFile($arguments[0])) {
            // A changed file is a new image.
            $this->setProperty('modified', filemtime((string) $arguments[0]));
        }

        $this->calls[] = ['name' => $name, 'arguments' => $arguments];

        return $this;
    }

    /** Intervention Image 2's way to open an image. */
    public function make(mixed $data): static
    {
        return $this->__call('make', [$data]);
    }

    /** Intervention Image 3's way to open an image. */
    public function read(mixed $input, mixed ...$decoders): static
    {
        return $this->__call('read', [$input, ...$decoders]);
    }

    /** Intervention Image 4's way to open an image. */
    public function decode(mixed $source, mixed ...$decoders): static
    {
        return $this->__call('decode', [$source, ...$decoders]);
    }

    public function setProperty(string $key, mixed $value): static
    {
        $this->properties[$key] = $value;

        return $this;
    }

    /** The cache key: the recorded calls, and the files' modification times. */
    public function checksum(): string
    {
        return md5(serialize($this->properties).serialize(Arguments::sanitize($this->calls)));
    }

    /** Runs the recorded calls on the manager, and returns the image. */
    public function process(): mixed
    {
        $this->image = $this->manager;

        foreach ($this->calls as $call) {
            $this->image = $this->image->{Intervention::method($call['name'])}(...$call['arguments']);
        }

        $this->calls = [];
        $this->properties = [];

        return $this->image;
    }

    /**
     * The image's bytes, from the cache or made now; with $returnObj, the
     * image itself.
     */
    public function get(?int $lifetime = null, bool $returnObj = false): mixed
    {
        $lifetime ??= $this->lifetime;
        $key = $this->checksum();

        $cached = $this->cache->get($key);

        if (is_string($cached) && $cached !== '') {
            $data = str_starts_with($cached, self::BASE64) ? (string) base64_decode(substr($cached, strlen(self::BASE64)), true) : $cached;

            $this->calls = [];
            $this->properties = [];

            return $returnObj ? $this->toObject($this->manager->{Intervention::readMethod()}($data), $key) : $data;
        }

        $image = $this->process();
        $encoded = Intervention::encode($image);

        // The database store keeps text: binary would be cut or refused.
        $stored = $this->cache->getStore() instanceof DatabaseStore ? self::BASE64.base64_encode($encoded) : $encoded;

        $this->cache->put($key, $stored, now()->addMinutes($lifetime));

        return $returnObj ? $this->toObject($image, $key) : $encoded;
    }

    private function toObject(object $image, string $key): object
    {
        if ($image instanceof ImageInterface || ! class_exists(Image::class)) {
            return $image;
        }

        /** @var Image $image */
        return (new CachedImage)->setFromOriginal($image, $key); // @phpstan-ignore arguments.count (Intervention Image 2's Image takes none)
    }

    private function isFile(mixed $value): bool
    {
        if (! is_string($value) && ! $value instanceof \Stringable) {
            return false;
        }

        $value = str_replace("\0", '', (string) $value);

        return strlen($value) <= PHP_MAXPATHLEN && is_file($value);
    }
}
