<?php

declare(strict_types=1);

namespace AIC\Tessera\Application;

use AIC\Form\Application\EnvelopeCodec;
use AIC\Form\Exception\InvalidEnvelope;
use AIC\Tessera\Domain\TesseraRequest;
use Psr\Http\Message\ServerRequestInterface;

use function array_key_exists;

/**
 * A component's props as Tessera sends them back (#74, protocol 2.5): the
 * token its opening marker carried, from `Tessera-Targets`, verified before
 * anything reads it. A token is signed, not encrypted. Each read takes the
 * request or, for a Form or Service that holds values, its TesseraRequest
 * (#400).
 */
final readonly class TesseraProps
{
    /**
     * @param EnvelopeCodec   $envelopeCodec   Opens and verifies the tokens it sealed.
     * @param TesseraRequests $tesseraRequests Reads the request's Tessera headers (#268).
     */
    public function __construct(
        private EnvelopeCodec $envelopeCodec,
        private TesseraRequests $tesseraRequests = new TesseraRequests(),
    ) {
    }

    /**
     * @param ServerRequestInterface $serverRequest The request.
     * @param string                 $target        The component's path, such as `content/stock-list`, or its
     *                                              anchor as `@stock-list` (#194).
     *
     * @throws InvalidEnvelope When the request carries a token for it that is malformed or altered.
     *
     * @return array<string, string> Its props; empty when the request sent none for it.
     */
    public function forTarget(ServerRequestInterface $serverRequest, string $target): array
    {
        return $this->forTesseraRequest($this->tesseraRequests->read($serverRequest), $target);
    }

    /**
     * @param TesseraRequest $tesseraRequest What the request sent through Tessera (#268).
     * @param string         $target         The component's path, or its anchor as `@NAME` (#194).
     *
     * @throws InvalidEnvelope When it carries a token for the target that is malformed or altered.
     *
     * @return array<string, string> Its props; empty when the request sent none for it.
     */
    public function forTesseraRequest(TesseraRequest $tesseraRequest, string $target): array
    {
        $token = $tesseraRequest->props($target);

        return $token === ''
            ? []
            : $this->envelopeCodec->openToken($token);
    }

    /**
     * @param ServerRequestInterface $serverRequest The request.
     * @param string                 $target        The component's path, or its anchor as `@NAME` (#194).
     * @param string                 $version       What the component's data is now, as its props seal it.
     *
     * @throws InvalidEnvelope When the request carries a token for it that is malformed or altered.
     *
     * @return bool Whether the request is a refresh of that component alone whose props carry that version, so a
     *              `PageUnchanged` answers it (#193).
     */
    public function unchanged(ServerRequestInterface $serverRequest, string $target, string $version): bool
    {
        return $this->unchangedFor($this->tesseraRequests->read($serverRequest), $target, $version);
    }

    /**
     * @param TesseraRequest $tesseraRequest What the request sent through Tessera (#268).
     * @param string         $target         The component's path, or its anchor as `@NAME` (#194).
     * @param string         $version        What the component's data is now, as its props seal it.
     *
     * @throws InvalidEnvelope When it carries a token for the target that is malformed or altered.
     *
     * @return bool Whether it is a refresh of that component alone whose props carry that version (#193).
     */
    public function unchangedFor(TesseraRequest $tesseraRequest, string $target, string $version): bool
    {
        if (!$tesseraRequest->refreshesOnly($target)) {
            return false;
        }

        $props = $this->forTesseraRequest($tesseraRequest, $target);

        return array_key_exists('version', $props) && $props['version'] === $version;
    }
}
