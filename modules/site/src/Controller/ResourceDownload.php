<?php

declare(strict_types=1);

namespace App\Site\Controller;

use AIC\Controller\Contracts\Stream;
use AIC\Controller\Contracts\StreamResponse;
use AIC\Controller\Domain\FileDownload;
use AIC\Http\Application\RequestInputs;
use App\Site\Service\RequestedFile;
use Override;
use Psr\Http\Message\ServerRequestInterface;

use function basename;

/**
 * GET /download/{file}: a file from the site module's resources directory,
 * as a download.
 */
final readonly class ResourceDownload implements Stream
{
    /**
     * The downloadable files, relative to the app's root.
     */
    private const string DIRECTORY = 'modules/site/resources';

    /**
     * @param RequestedFile $requestedFile Files under the app's root.
     * @param RequestInputs $requestInputs Reads the route's `file`.
     */
    public function __construct(
        private RequestedFile $requestedFile,
        private RequestInputs $requestInputs,
    ) {
    }

    /**
     * @param ServerRequestInterface $serverRequest The request, with the `file` attribute.
     *
     * @return StreamResponse The file as a download, or one byte range of it.
     */
    #[Override]
    public function stream(ServerRequestInterface $serverRequest): StreamResponse
    {
        $file = basename($this->requestInputs->read($serverRequest)->route('file'));

        return new FileDownload(
            $this->requestedFile->path($file, self::DIRECTORY),
            $this->requestedFile->mediaType($file),
            $file,
            $serverRequest,
        );
    }
}
