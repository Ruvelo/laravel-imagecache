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
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Serves /{route}/{template}/{filename}: the image from one of the configured
 * paths with the template applied, cached. "original" serves the file as it
 * is, "download" as an attachment.
 */
class ImageCacheController extends Controller
{
    public function getResponse(Request $request, string $template, string $filename): SymfonyResponse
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

        $this->guardSize($path);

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

    /**
     * The file as it is, streamed from disk. Only images: anything else in
     * the paths (an HTML page, a PHP file) is a 404, never served as itself
     * from the app's origin.
     */
    public function getOriginal(Request $request, string $filename): SymfonyResponse
    {
        $path = $this->getImagePath($filename);
        $type = (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: '';

        abort_unless(str_starts_with($type, 'image/'), 404);

        $response = new BinaryFileResponse($path, 200, $this->headers($type), true, null, false, false);
        // The file's time and size: no need to read it to answer a 304.
        $response->setEtag(md5(filemtime($path).':'.filesize($path).':'.$path));
        $response->setLastModified(\DateTimeImmutable::createFromFormat('U', (string) filemtime($path)) ?: null);
        $response->isNotModified($request);

        return $response;
    }

    public function getDownload(Request $request, string $filename): SymfonyResponse
    {
        $response = $this->getOriginal($request, $filename);
        $response->headers->set(
            'Content-Disposition',
            HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, basename($filename), Str::ascii(basename($filename)) ?: 'download')
        );

        return $response;
    }

    /** A 404 for an image whose header declares more pixels than imagecache.max_pixels. */
    protected function guardSize(string $path): void
    {
        $max = config('imagecache.max_pixels', 100_000_000);

        if (! is_numeric($max)) {
            return;
        }

        $size = @getimagesize($path);

        abort_if($size !== false && (int) $max < $size[0] * $size[1], 404);
    }

    /**
     * @return array<string, string>
     */
    private function headers(string $type): array
    {
        $headers = [
            'Content-Type' => $type,
            'Cache-Control' => 'max-age='.((int) config('imagecache.lifetime') * 60).', public',
            'X-Content-Type-Options' => 'nosniff',
        ];

        // An SVG can carry script: opened on its own, it runs none.
        if ($type === 'image/svg+xml') {
            $headers['Content-Security-Policy'] = "default-src 'none'; style-src 'unsafe-inline'; sandbox";
        }

        return $headers;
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
            if ($path !== false && is_file($path) && str_starts_with($path, rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)) {
                return $path;
            }
        }

        abort(404);
    }

    protected function buildResponse(Request $request, string $content): Response
    {
        $etag = md5($content);

        $response = new Response($content, 200, [
            ...$this->headers((new \finfo(FILEINFO_MIME_TYPE))->buffer($content) ?: 'application/octet-stream'),
            'Content-Length' => (string) strlen($content),
        ]);

        $response->setEtag($etag);

        // A browser that has this version gets a 304, with no body.
        $response->isNotModified($request);

        return $response;
    }
}
