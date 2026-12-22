<?php

declare(strict_types=1);

namespace Ruvelo\ImageCache\Legacy;

use Intervention\Image\Image;

/**
 * Intervention Image 2's image, with the key it was cached under, as
 * intervention/imagecache's CachedImage. Only loaded with Intervention Image 2.
 */
class CachedImage extends Image
{
    /** @var string */
    public $cachekey = '';

    public function setFromOriginal(Image $original, string $cachekey): static
    {
        $this->driver = $original->driver;
        $this->core = $original->core;
        $this->backups = $original->backups;
        $this->encoded = $original->encoded;
        $this->mime = $original->mime;
        $this->dirname = $original->dirname;
        $this->basename = $original->basename;
        $this->extension = $original->extension;
        $this->filename = $original->filename;
        $this->cachekey = $cachekey;

        return $this;
    }
}
