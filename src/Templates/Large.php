<?php

declare(strict_types=1);

namespace Ruvelo\ImageCache\Templates;

use Ruvelo\ImageCache\Support\Intervention;

/**
 * Crops to 480×360, as intervention/imagecache's Large template did.
 */
class Large
{
    public function apply(object $image): object
    {
        return Intervention::isV3() ? $image->cover(480, 360) : $image->fit(480, 360); // @phpstan-ignore method.notFound, method.notFound (the image, or ImageCache recording it)
    }

    /** Intervention Image 2's name for apply(). */
    public function applyFilter(object $image): object
    {
        return $this->apply($image);
    }
}
