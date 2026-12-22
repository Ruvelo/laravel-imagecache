<?php

declare(strict_types=1);

namespace Ruvelo\ImageCache\Templates;

use Ruvelo\ImageCache\Support\Intervention;

/**
 * Crops to 120×90, as intervention/imagecache's Small template did.
 */
class Small
{
    public function apply(object $image): object
    {
        return Intervention::isV3() ? $image->cover(120, 90) : $image->fit(120, 90); // @phpstan-ignore method.notFound, method.notFound (the image, or ImageCache recording it)
    }

    /** Intervention Image 2's name for apply(). */
    public function applyFilter(object $image): object
    {
        return $this->apply($image);
    }
}
