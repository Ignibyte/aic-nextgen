<?php

declare(strict_types=1);

namespace Gates\Application;

use function preg_replace;

/**
 * What gate:23 masks in an answer before it compares the two sites' (#372, out of `NativeSiteComparer`): the
 * values that differ between two runs by design, as times and relative ages (#417: the passes read the clock a
 * minute or more apart, so an age can cross a unit between them), record ids, tokens, the lists the shared
 * database grows, and the SQLite library's version.
 */
final readonly class NativeSiteMasks
{
    /**
     * The volatile values and what they read as once normalised.
     */
    private const array MASKS = [
        '#/notes/\\d+#' => '/notes/<id>',
        '#/statements/\\d+#' => '/statements/<id>',
        '#/_profiler/[0-9a-f]{32}#' => '/_profiler/<profile>',
        '#<(ul|p) id="(waiting|failed|notifications|content-pages|stock|notes)">.*?</\\1>#s' => '<$2-list>',
        '#<p id="no-notes">.*?</p>#s' => '<notes-list>',
        '#after=[0-9a-f]{32}#' => 'after=<profile>',
        '#browser=[0-9a-f]{16}#' => 'browser=<browser>',
        '#data-t-props="[\\w.~+/=-]+"#' => 'data-t-props="<props>"',
        '#id="note-count" class="aic-badge">\\d+#' => 'id="note-count" class="aic-badge"><count>',
        '/"(exp|client_id_issued_at)":\\d+/' => '"$1":<time>',
        '/"access_token":"[0-9a-f]{64}"/' => '"access_token":"<token>"',
        '/"client_secret":"[0-9a-f]{64}"/' => '"client_secret":"<secret>"',
        '/"refresh_token":"[0-9a-f]{64}"/' => '"refresh_token":"<token>"',
        '/([?&])code=[0-9a-f]{64}/' => '$1code=<code>',
        '/dcr-[0-9a-f]{16}/' => 'dcr-<id>',
        '/name="aic_csrf" value="[0-9a-f]{64}"/' => 'name="aic_csrf" value="<token>"',
        '/name="aic_envelope" value="[\\w.-]+"/' => 'name="aic_envelope" value="<envelope>"',
        '/name="tessera-csrf-token" content="[0-9a-f]{64}"/' => 'name="tessera-csrf-token" content="<token>"',
        '/SQLite \\d+\\.\\d+\\.\\d+/' => 'SQLite <version>',
        '/\\b(\\d+ ?[a-z]{1,7} ago|just now)\\b/' => '<age>',
        '/\\d{4}-\\d{2}-\\d{2}T\\d{2}:\\d{2}:\\d{2}(\\.\\d+)?Z/' => '<time>',
        '/\\d{4}-\\d{2}-\\d{2}[ T]\\d{2}:\\d{2}( [A-Z]{2,5}|[+-]\\d{2}(:\\d{2})?)?(?![\\d:])/' => '<time>',
        '/\\d{4}-\\d{2}-\\d{2} \\d{2}:\\d{2}:\\d{2}(\\.\\d+)?[+-]\\d{2}(:\\d{2})?/' => '<time>',
    ];

    /**
     * @param string $text Text from an answer.
     *
     * @return string The text with each volatile value masked.
     */
    public function masked(string $text): string
    {
        foreach (self::MASKS as $pattern => $replacement) {
            $text = preg_replace($pattern, $replacement, $text) ?? $text;
        }

        return $text;
    }
}
