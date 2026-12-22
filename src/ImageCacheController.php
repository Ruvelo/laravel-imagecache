<?php

declare(strict_types=1);

namespace Ruvelo\ImageCache;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Intervention\Image\Exception\NotReadableException;
use Intervention\Image\Exceptions\DecoderException;
use Ruvelo\ImageCache\Support\Intervention;
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * Serves /{route}/{template}/{filename}: the image from one of the configured
 * paths with the template applied, cached. "original" serves the file as it
 * is, "download" as an attachment.
 */
class ImageCacheController extends Controller
{
    public function getResponse(Request $request, string $template, string $filename): Response
    {
        return match (strtolower($template)) {
            'original' => $this->getOriginal($request, $filename),
            'download' => $this->getDownload($request, $filename),
            default => $this->getImage($request, $template, $filename),
        };
    }

    public function getImage(Request $request, string $template, string $filename): Response
    {
        $template = $this->getTemplate($template);
        $path = $this->getImagePath($filename);
        $read = Intervention::readMethod();

        try {
            $content = app(ImageCacheManager::class)->cache(
                fn (ImageCache $image) => Intervention::applyTemplate($image->{$read}($path), $template),
                (int) config('imagecache.lifetime'),
            );
        } catch (NotReadableException|DecoderException) { // @phpstan-ignore class.notFound (Intervention Image 2's NotReadableException)
            abort(404); // a file in the path that isn't an image
        }

        return $this->buildResponse($request, $content);
    }

    public function getOriginal(Request $request, string $filename): Response
    {
        return $this->buildResponse($request, (string) file_get_contents($this->getImagePath($filename)));
    }

    public function getDownload(Request $request, string $filename): Response
    {
        return $this->getOriginal($request, $filename)->header(
            'Content-Disposition',
            HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, basename($filename), Str::ascii(basename($filename)) ?: 'download')
        );
    }

    /** The template's closure or object; 404 when there's none by that name. */
    protected function getTemplate(string $template): mixed
    {
        $template = config("imagecache.templates.{$template}");

        return match (true) {
            $template instanceof Closure => $template,
            is_callable($template) => Closure::fromCallable($template),
            is_string($template) && class_exists($template) => new $template,
            default => abort(404),
        };
    }

    /** The file in the first configured path that has it; 404 when none, or outside them. */
    protected function getImagePath(string $filename): string
    {
        foreach ((array) config('imagecache.paths') as $directory) {
            $root = realpath((string) $directory);
            $path = $root === false ? false : realpath($root.DIRECTORY_SEPARATOR.$filename);

            // realpath() resolves "..", so nothing outside the directory is served.
            if ($path !== false && is_file($path) && str_starts_with($path, $root.DIRECTORY_SEPARATOR)) {
                return $path;
            }
        }

        abort(404);
    }

    protected function buildResponse(Request $request, string $content): Response
    {
        $etag = md5($content);
        $minutes = (int) config('imagecache.lifetime');

        $response = new Response($content, 200, [
            'Content-Type' => (new \finfo(FILEINFO_MIME_TYPE))->buffer($content) ?: 'application/octet-stream',
            'Cache-Control' => 'max-age='.($minutes * 60).', public',
            'Content-Length' => (string) strlen($content),
        ]);

        $response->setEtag($etag);

        // A browser that has this version gets a 304, with no body.
        $response->isNotModified($request);

        return $response;
    }
}
