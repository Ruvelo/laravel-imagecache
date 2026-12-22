<?php

declare(strict_types=1);

namespace Ruvelo\ImageCache\Templates;

use Ruvelo\ImageCache\Support\Intervention;

/**
 * Crops to 240×180, as intervention/imagecache's Medium template did.
 */
class Medium
{
    public function apply(object $image): object
    {
        return Intervention::isV3() ? $image->cover(240, 180) : $image->fit(240, 180); // @phpstan-ignore method.notFound, method.notFound (the image, or ImageCache recording it)
    }

    /** Intervention Image 2's name for apply(). */
    public function applyFilter(object $image): object
    {
        return $this->apply($image);
    }
}
