<?php

declare(strict_types=1);

namespace App\Site\Service;

use AIC\Http\Domain\AssetMediaTypes;

use function basename;

/**
 * The file a `file` route value names, in a directory under the app's root
 * the caller names: only its base name is used, so a request cannot reach
 * outside the directory. Its media type comes from its extension; the Stream
 * builds the download (#387).
 */
final readonly class RequestedFile
{
    /**
     * @param string          $root            The app's root directory.
     * @param AssetMediaTypes $assetMediaTypes The framework's extension-to-media-type mapping.
     */
    public function __construct(
        private string $root,
        private AssetMediaTypes $assetMediaTypes = new AssetMediaTypes(),
    ) {
    }

    /**
     * @param string $file      The `file` route value.
     * @param string $directory The directory it is served from, relative to the app's root.
     *
     * @return string The file's path: its base name only, so it never leaves the directory.
     */
    public function path(string $file, string $directory): string
    {
        return $this->root . '/' . $directory . '/' . basename($file);
    }

    /**
     * @param string $file The `file` route value.
     *
     * @return string Its media type, from its extension.
     */
    public function mediaType(string $file): string
    {
        return $this->assetMediaTypes->forFile(basename($file));
    }
}
