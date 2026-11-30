<?php

declare(strict_types=1);

namespace AIC\Database\Infrastructure;

use function preg_match;
use function str_replace;

/**
 * SQLite's `regexp()` (#370), which it calls for `value REGEXP pattern` and
 * ships none of: a PCRE match over UTF-8, registered on every SQLite
 * connection, so a schema check's `matches()` holds there as Postgres's `~`
 * does. A null value gives null, as `NULL ~ pattern` does.
 */
final readonly class SqliteRegexp
{
    /**
     * @param string      $pattern The regular expression, without delimiters.
     * @param string|null $value   The value tested.
     *
     * @return int|null 1 when it matches, 0 when not; null for a null value.
     */
    public function matches(string $pattern, ?string $value): ?int
    {
        if ($value === null) {
            return null;
        }

        return preg_match('~' . str_replace('~', '\\~', $pattern) . '~u', $value) === 1
            ? 1
            : 0;
    }
}
