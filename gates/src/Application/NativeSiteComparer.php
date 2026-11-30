<?php

declare(strict_types=1);

namespace Gates\Application;

use Gates\Domain\BodyDifference;
use Gates\Domain\CapturedIds;
use Gates\Domain\HttpClient;
use Gates\Domain\HttpExchange;
use Gates\Domain\NativeSiteAnswer;
use Gates\Domain\NativeSiteCaptures;
use Gates\Domain\NativeSiteSession;
use Gates\Domain\NativeSiteSetup;
use Gates\Domain\NativeSiteStep;

use function array_keys;
use function array_map;
use function array_unique;
use function is_string;
use function mb_strtolower;
use function mb_trim;
use function parse_url;
use function preg_replace;
use function sprintf;

use const PHP_URL_PATH;

/**
 * Runs the step script against one site, and compares two sites' answers
 * (gate:23): status, content type, location and body, with what changes from
 * run to run normalised away at comparison: timestamps, note and statement ids (#336), OAuth tokens,
 * codes, secrets and registered client ids (#331, #352), and the host in a location.
 */
final readonly class NativeSiteComparer
{
    /**
     * The volatile values and what they read as once normalised.
     */
    private const array VOLATILE = [
        '#/notes/\\d+#' => '/notes/<id>',
        '#/statements/\\d+#' => '/statements/<id>',
        '#/_profiler/[0-9a-f]{32}#' => '/_profiler/<profile>',
        '#<(ul|p) id="(waiting|failed|notifications|content-pages|stock)">.*?</\\1>#s' => '<$2-list>',
        '#after=[0-9a-f]{32}#' => 'after=<profile>',
        '#browser=[0-9a-f]{16}#' => 'browser=<browser>',
        '#data-t-props="[\\w.~+/=-]+"#' => 'data-t-props="<props>"',
        '/"(exp|client_id_issued_at)":\\d+/' => '"$1":<time>',
        '/"access_token":"[0-9a-f]{64}"/' => '"access_token":"<token>"',
        '/"client_secret":"[0-9a-f]{64}"/' => '"client_secret":"<secret>"',
        '/"refresh_token":"[0-9a-f]{64}"/' => '"refresh_token":"<token>"',
        '/([?&])code=[0-9a-f]{64}/' => '$1code=<code>',
        '/dcr-[0-9a-f]{16}/' => 'dcr-<id>',
        '/name="aic_csrf" value="[0-9a-f]{64}"/' => 'name="aic_csrf" value="<token>"',
        '/name="aic_envelope" value="[\\w.-]+"/' => 'name="aic_envelope" value="<envelope>"',
        '/name="tessera-csrf-token" content="[0-9a-f]{64}"/' => 'name="tessera-csrf-token" content="<token>"',
        '/\\d{4}-\\d{2}-\\d{2}T\\d{2}:\\d{2}:\\d{2}(\\.\\d+)?Z/' => '<time>',
        '/\\d{4}-\\d{2}-\\d{2} \\d{2}:\\d{2}( [A-Z]{2,5}|[+-]\\d{2}(:\\d{2})?)?(?![\\d:])/' => '<time>',
        '/\\d{4}-\\d{2}-\\d{2} \\d{2}:\\d{2}:\\d{2}(\\.\\d+)?[+-]\\d{2}(:\\d{2})?/' => '<time>',
    ];

    /**
     * @param HttpClient        $httpClient        Sends the requests.
     * @param NativeSiteAnchors $nativeSiteAnchors Resolves a step's `@NAME` targets from the site's page (#188).
     * @param GateConsole       $gateConsole       Runs a step's app commands before it is sent (#209, #210).
     */
    public function __construct(
        private HttpClient $httpClient,
        private NativeSiteAnchors $nativeSiteAnchors,
        private GateConsole $gateConsole,
    ) {
    }

    /**
     * @param NativeSiteSetup       $nativeSiteSetup Where the two sites listen.
     * @param list<NativeSiteStep>  $steps           The steps to send, in order.
     * @param string                $password        The gate user's password.
     * @param string                $root            The app's root.
     * @param array<string, string> $env             The sites' environment.
     *
     * @return array{list<NativeSiteAnswer>, list<NativeSiteAnswer>} PHP's answers, then the compiled site's (#234).
     */
    public function both(
        NativeSiteSetup $nativeSiteSetup,
        array $steps,
        string $password,
        string $root,
        array $env,
    ): array {
        return [
            $this->run('http://127.0.0.1:' . $nativeSiteSetup->phpPort, $steps, $password, $root, $env),
            $this->run('http://127.0.0.1:' . $nativeSiteSetup->nativePort, $steps, $password, $root, $env),
        ];
    }

    /**
     * @param string                $origin   `http://host:port` of the site.
     * @param list<NativeSiteStep>  $steps    The steps to send, in order.
     * @param string                $password The gate user's password, for `{password}`; empty when there is none.
     * @param string                $root     The app's root, where a step's app commands run.
     * @param array<string, string> $env      The sites' environment, the commands' too.
     *
     * @return list<NativeSiteAnswer> One answer per step, with the path it was sent to (#171), as sent: the
     *                                HTML lint reads it whole (#170).
     */
    public function run(string $origin, array $steps, string $password, string $root, array $env): array
    {
        $nativeSiteSession = new NativeSiteSession($password);
        $answers = [];

        foreach ($steps as $step) {
            $console = $this->gateConsole->before($step, $root, $env);
            $path = $nativeSiteSession->path($step);
            $exchange = $this->httpClient->send(
                $origin,
                $step->method,
                $path,
                $nativeSiteSession->form($step),
                $this->nativeSiteAnchors->resolved($origin, $path, $nativeSiteSession->header($step)),
                $step->events,
            );
            $nativeSiteSession->absorb($step, $exchange, self::path($exchange->location));
            $captured = $step->captured(self::path($exchange->location), $exchange->body);
            $answers[] = new NativeSiteAnswer($path, $exchange, $captured, $console);
        }

        return $answers;
    }

    /**
     * @param list<NativeSiteStep>   $steps    The steps.
     * @param list<NativeSiteAnswer> $expected The interpreted site's answers.
     * @param list<NativeSiteAnswer> $actual   The compiled site's answers.
     *
     * @return list<string> One line per difference or wrong status; empty when the sites agree.
     */
    public function differences(array $steps, array $expected, array $actual): array
    {
        $differences = [];
        $phpCaptured = new NativeSiteCaptures($expected);
        $nativeCaptured = new NativeSiteCaptures($actual);
        $capturedIds = new CapturedIds($phpCaptured->ids(), $nativeCaptured->ids());

        foreach ($steps as $index => $step) {
            $rawPhp = self::exchange($expected[$index] ?? null);
            $php = self::normalised($rawPhp, $phpCaptured);
            $native = self::alike(self::exchange($actual[$index] ?? null), $rawPhp, $php, $nativeCaptured);

            $worked = self::worked($expected[$index] ?? null, $actual[$index] ?? null);

            foreach ([...self::compared($step, $php, $native, $capturedIds), ...$worked] as $difference) {
                $differences[] = sprintf('%s (%s %s): %s', $step->name, $step->method, $step->path, $difference);
            }
        }

        return $differences;
    }

    /**
     * @param NativeSiteStep $nativeSiteStep The step.
     * @param HttpExchange   $php            The interpreted answer.
     * @param HttpExchange   $native         The compiled answer.
     * @param CapturedIds    $capturedIds    Where the two may differ by their sites' record ids.
     *
     * @return list<string> What differs, or which status is not the step's.
     */
    private static function compared(
        NativeSiteStep $nativeSiteStep,
        HttpExchange $php,
        HttpExchange $native,
        CapturedIds $capturedIds,
    ): array {
        $found = [];

        if ($php->status !== $nativeSiteStep->status) {
            $found[] = sprintf('PHP answered %d, not %d', $php->status, $nativeSiteStep->status);
        }

        if ($native->status !== $php->status) {
            $found[] = sprintf('status %d natively, %d in PHP', $native->status, $php->status);
        }

        if ($native->contentType !== $php->contentType) {
            $found[] = sprintf('content type "%s" natively, "%s" in PHP', $native->contentType, $php->contentType);
        }

        if (!$capturedIds->agree($php->location, $native->location)) {
            $found[] = sprintf('location "%s" natively, "%s" in PHP', $native->location, $php->location);
        }

        if (!$capturedIds->agree($php->body, $native->body)) {
            $found[] = (new BodyDifference($native->body, $php->body))->line();
        }

        return [...$found, ...self::headers($php, $native, $capturedIds)];
    }

    /**
     * @param NativeSiteAnswer|null $php    The step's interpreted answer; null when the site gave none.
     * @param NativeSiteAnswer|null $native The step's compiled answer; null when the site gave none.
     *
     * @return list<string> Each pass whose app commands failed before the step (#209, #210), with why.
     */
    private static function worked(?NativeSiteAnswer $php, ?NativeSiteAnswer $native): array
    {
        $found = [];

        if ($php instanceof NativeSiteAnswer && $php->console !== '') {
            $found[] = 'before the PHP pass, ' . $php->console;
        }

        if ($native instanceof NativeSiteAnswer && $native->console !== '') {
            $found[] = 'before the native pass, ' . $native->console;
        }

        return $found;
    }

    /**
     * @param NativeSiteAnswer|null $nativeSiteAnswer A step's answer; null when the site gave none.
     *
     * @return HttpExchange Its exchange; status 0 and empty for none.
     */
    private static function exchange(?NativeSiteAnswer $nativeSiteAnswer): HttpExchange
    {
        return $nativeSiteAnswer instanceof NativeSiteAnswer
            ? $nativeSiteAnswer->httpExchange
            : new HttpExchange(0, '', '', '');
    }

    /**
     * @param HttpExchange       $rawNative          The compiled answer, as sent.
     * @param HttpExchange       $rawPhp             The interpreted answer, as sent.
     * @param HttpExchange       $php                The interpreted answer, normalised.
     * @param NativeSiteCaptures $nativeSiteCaptures The records the compiled site created.
     *
     * @return HttpExchange The compiled answer normalised; with the interpreted body when the two bodies were
     *                      byte-identical, since identical bytes are never a difference and each site's captured
     *                      ids could otherwise mask them apart (#236: `=500` in a static script).
     */
    private static function alike(
        HttpExchange $rawNative,
        HttpExchange $rawPhp,
        HttpExchange $php,
        NativeSiteCaptures $nativeSiteCaptures,
    ): HttpExchange {
        $httpExchange = self::normalised($rawNative, $nativeSiteCaptures);

        return $rawNative->body === $rawPhp->body
            ? new HttpExchange(
                $httpExchange->status,
                $httpExchange->contentType,
                $httpExchange->location,
                $php->body,
                '',
                $httpExchange->headers,
            )
            : $httpExchange;
    }

    /**
     * @param HttpExchange       $httpExchange       An answer.
     * @param NativeSiteCaptures $nativeSiteCaptures The records its site created (#178, #214).
     *
     * @return HttpExchange The answer with its volatile values normalised.
     */
    private static function normalised(HttpExchange $httpExchange, NativeSiteCaptures $nativeSiteCaptures): HttpExchange
    {
        $normal = static fn (string $text): string => self::volatile($nativeSiteCaptures->normalised($text));

        return new HttpExchange(
            $httpExchange->status,
            mb_strtolower(mb_trim($httpExchange->contentType)),
            $normal(self::path($httpExchange->location)),
            $normal($httpExchange->body),
            '',
            array_map($normal, $httpExchange->headers),
        );
    }

    /**
     * @param string $text Text from an answer.
     *
     * @return string The text with timestamps and note ids normalised.
     */
    private static function volatile(string $text): string
    {
        foreach (self::VOLATILE as $pattern => $replacement) {
            $text = preg_replace($pattern, $replacement, $text) ?? $text;
        }

        return $text;
    }

    /**
     * @param string $location A `Location` value.
     *
     * @return string Its path; empty for none.
     */
    private static function path(string $location): string
    {
        $path = parse_url($location, PHP_URL_PATH);

        return is_string($path)
            ? $path
            : '';
    }

    /**
     * @param HttpExchange $php         The interpreted answer.
     * @param HttpExchange $native      The compiled answer.
     * @param CapturedIds  $capturedIds Where the two may differ by their sites' record ids.
     *
     * @return list<string> Each compared header (#173) whose value differs, or that only one site sent.
     */
    private static function headers(HttpExchange $php, HttpExchange $native, CapturedIds $capturedIds): array
    {
        $found = [];

        foreach (array_unique([...array_keys($php->headers), ...array_keys($native->headers)]) as $name) {
            $nativeValue = $native->headers[$name] ?? '';
            $phpValue = $php->headers[$name] ?? '';

            if ($capturedIds->agree($phpValue, $nativeValue)) {
                continue;
            }

            $found[] = sprintf('header %s "%s" natively, "%s" in PHP', $name, $nativeValue, $phpValue);
        }

        return $found;
    }
}
