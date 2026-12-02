<?php

declare(strict_types=1);

namespace App\Account\Controller;

use AIC\Controller\Contracts\Stream;
use AIC\Controller\Contracts\StreamResponse;
use AIC\Storage\Application\PrivateFiles;
use App\Account\Service\KeptUploads;
use InvalidArgumentException;
use Override;
use Psr\Http\Message\ServerRequestInterface;

/**
 * `GET /uploads/latest` (#213): the last accepted upload's private copy, from
 * the app's private files, as a download; one byte range honoured.
 */
final readonly class UploadDownload implements Stream
{
    /**
     * @param PrivateFiles $privateFiles The private files, the kept copy among them.
     */
    public function __construct(
        private PrivateFiles $privateFiles,
    ) {
    }

    /**
     * @param ServerRequestInterface $serverRequest The request.
     *
     * @throws InvalidArgumentException When the key is malformed.
     *
     * @return StreamResponse The private copy; 404 before the first upload.
     */
    #[Override]
    public function stream(ServerRequestInterface $serverRequest): StreamResponse
    {
        return $this->privateFiles->download(KeptUploads::PRIVATE_KEY, 'application/octet-stream', 'latest.bin', $serverRequest);
    }
}
