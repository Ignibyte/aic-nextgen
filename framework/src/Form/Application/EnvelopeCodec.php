<?php

declare(strict_types=1);

namespace AIC\Form\Application;

use AIC\Component\Domain\HiddenInput;
use AIC\Form\Exception\InvalidEnvelope;
use AIC\Http\Domain\InputValues;
use AIC\Secret\Application\HmacSigner;
use AIC\Session\Domain\StringMapJson;
use JsonException;

use function base64_decode;
use function base64_encode;
use function rtrim;
use function strpos;
use function strtr;
use function substr;

/**
 * Signed envelopes (#43): string values the server gives a form, which come
 * back unaltered or not at all. An envelope is the values as base64url JSON,
 * a dot, and their HMAC; a form carries it as the hidden `aic_envelope`.
 */
final readonly class EnvelopeCodec
{
    /**
     * The form field that carries an envelope.
     */
    public const string FIELD = 'aic_envelope';

    /**
     * @param HmacSigner    $hmacSigner    Signs with the app secret.
     * @param StringMapJson $stringMapJson Encodes the values.
     */
    public function __construct(
        private HmacSigner $hmacSigner,
        private StringMapJson $stringMapJson = new StringMapJson(),
    ) {
    }

    /**
     * @param array<string, string> $values The values to seal.
     *
     * @throws JsonException When they cannot be encoded.
     *
     * @return string The envelope.
     */
    public function seal(array $values): string
    {
        $body = rtrim(strtr(base64_encode($this->stringMapJson->encode($values)), '+/', '-_'), '=');

        return $body . '.' . $this->hmacSigner->sign($body);
    }

    /**
     * @param array<string, string> $values The values to seal.
     *
     * @throws JsonException When they cannot be encoded.
     *
     * @return HiddenInput The hidden field that carries them.
     */
    public function field(array $values): HiddenInput
    {
        return new HiddenInput(self::FIELD, $this->seal($values));
    }

    /**
     * @param InputValues $inputValues A posted form's values.
     *
     * @throws InvalidEnvelope When its envelope is missing, malformed or altered.
     *
     * @return array<string, string> The envelope's values.
     */
    public function open(InputValues $inputValues): array
    {
        return $this->openToken($inputValues->posted(self::FIELD));
    }

    /**
     * @param string $envelope An envelope as seal() made it, such as a component's props token (#74).
     *
     * @throws InvalidEnvelope When it is empty, malformed or altered.
     *
     * @return array<string, string> Its values.
     */
    public function openToken(string $envelope): array
    {
        $dot = strpos($envelope, '.');
        $body = $dot === false
            ? ''
            : substr($envelope, 0, $dot);

        if ($dot === false || $body === '' || !$this->hmacSigner->verify($body, substr($envelope, $dot + 1))) {
            throw new InvalidEnvelope('The envelope is missing or was altered.');
        }

        $json = base64_decode(strtr($body, '-_', '+/'), true);

        return $this->stringMapJson->decode($json === false ? '' : $json);
    }
}
