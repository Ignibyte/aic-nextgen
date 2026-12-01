<?php

declare(strict_types=1);

namespace AIC\Profiler\Application;

use AIC\Database\Contracts\DatabaseDriver;
use AIC\Profiler\Domain\ProfileQuery;

/**
 * The profiler's queries for each database (#375): the stored profile JSON read on Postgres through jsonb's
 * operators and `jsonb_array_elements … WITH ORDINALITY`, on SQLite through json1's `json_extract()` and
 * `json_each()`, each answering the same columns, so a profile reads alike on both.
 */
final readonly class ProfileQueries
{
    private const string POSTGRES_ROWS = "SELECT id, to_char(created_at, 'HH24:MI:SS') AS kept, method, path, status, microseconds,"
        . " coalesce(profile::jsonb->>'kind', '') AS kind,"
        . " coalesce(profile::jsonb->'tessera'->>'Tessera-Request', '') AS tessera,"
        . " coalesce(profile::jsonb->'tessera'->>'Tessera-Targets', '') AS targets,"
        . " coalesce(jsonb_array_length(profile::jsonb->'statements'), 0) AS statements,"
        . " coalesce((profile::jsonb->>'bytes')::bigint, 0) AS bytes FROM aic_profiles";

    private const string POSTGRES_LIST = self::POSTGRES_ROWS . " WHERE (? = '' OR position(? in path) > 0)"
        . " AND (? = '' OR profile::jsonb->>'kind' = ?) AND (? = 0 OR status = ?)"
        . ' ORDER BY created_at DESC, id DESC LIMIT 100';

    private const string POSTGRES_NEWER = self::POSTGRES_ROWS . " WHERE profile::jsonb->>'browser' = ?"
        . ' AND (created_at, id) >= (SELECT created_at, id FROM aic_profiles WHERE id = ?)'
        . ' ORDER BY created_at, id LIMIT 20';

    private const string POSTGRES_VIEW = "SELECT coalesce(profile::jsonb->>'handler', '') AS handler,"
        . " coalesce(profile::jsonb->>'user', '') AS user_id,"
        . " coalesce((profile::jsonb->'microseconds'->>'middleware')::bigint, 0) AS middleware,"
        . " coalesce((profile::jsonb->'microseconds'->>'handler')::bigint, 0) AS handled,"
        . " coalesce((profile::jsonb->'microseconds'->>'render')::bigint, 0) AS render,"
        . " coalesce(profile::jsonb->>'body', '') AS body, coalesce(profile::jsonb->>'query', '') AS query"
        . ' FROM aic_profiles WHERE id = ?';

    private const string POSTGRES_STATEMENTS = "SELECT coalesce(s->>'sql', '') AS sql,"
        . " coalesce((s->>'microseconds')::bigint, 0) AS microseconds, coalesce((s->>'rows')::bigint, 0) AS row_count"
        . " FROM aic_profiles, jsonb_array_elements(profile::jsonb->'statements') WITH ORDINALITY AS e(s, n)"
        . ' WHERE id = ? ORDER BY n';

    private const string POSTGRES_COMPONENTS = "SELECT coalesce(c->>'path', '') AS path, coalesce(c->>'component', '') AS component,"
        . " coalesce((c->>'microseconds')::bigint, 0) AS microseconds"
        . " FROM aic_profiles, jsonb_array_elements(profile::jsonb->'components') WITH ORDINALITY AS e(c, n)"
        . ' WHERE id = ? ORDER BY n';

    private const string POSTGRES_CALLS = "SELECT coalesce(c->>'method', '') AS method, coalesce(c->>'url', '') AS url,"
        . " coalesce((c->>'status')::bigint, 0) AS status, coalesce((c->>'microseconds')::bigint, 0) AS microseconds"
        . " FROM aic_profiles, jsonb_array_elements(coalesce(profile::jsonb->'calls', '[]'::jsonb)) WITH ORDINALITY AS e(c, n)"
        . ' WHERE id = ? ORDER BY n';

    private const string POSTGRES_TEXTS = 'SELECT key, value FROM aic_profiles,'
        . " jsonb_each_text(coalesce(profile::jsonb -> ?, '{}'::jsonb)) WHERE id = ? ORDER BY key";

    private const string POSTGRES_NAMES = 'SELECT value FROM aic_profiles,'
        . " jsonb_array_elements_text(coalesce(profile::jsonb -> ?, '[]'::jsonb)) WITH ORDINALITY AS e(value, n)"
        . ' WHERE id = ? ORDER BY n';

    private const string POSTGRES_PREVIOUS = 'SELECT p.id FROM aic_profiles p, aic_profiles c WHERE c.id = ?'
        . " AND coalesce(c.profile::jsonb->>'browser', '') <> ''"
        . " AND p.profile::jsonb->>'browser' = c.profile::jsonb->>'browser'"
        . ' AND (p.created_at, p.id) < (c.created_at, c.id) ORDER BY p.created_at DESC, p.id DESC LIMIT 1';

    private const string POSTGRES_FULL = "SELECT coalesce((profile::jsonb->>'bytes')::bigint, 0) AS bytes FROM aic_profiles"
        . " WHERE path = ? AND coalesce(profile::jsonb->'tessera'->>'Tessera-Request', '') = ''"
        . " AND coalesce(profile::jsonb->'answer'->>'Content-Type', '') LIKE 'text/html%'"
        . ' ORDER BY created_at DESC, id DESC LIMIT 1';

    private const string POSTGRES_PRUNE = 'DELETE FROM aic_profiles WHERE id IN'
        . ' (SELECT id FROM aic_profiles ORDER BY created_at DESC, id DESC OFFSET 500)';

    private const string SQLITE_ROWS = "SELECT id, strftime('%H:%M:%S', created_at) AS kept, method, path, status, microseconds,"
        . " coalesce(json_extract(profile, '$.kind'), '') AS kind,"
        . " coalesce(json_extract(profile, '$.tessera.\"Tessera-Request\"'), '') AS tessera,"
        . " coalesce(json_extract(profile, '$.tessera.\"Tessera-Targets\"'), '') AS targets,"
        . " coalesce(json_array_length(profile, '$.statements'), 0) AS statements,"
        . " coalesce(CAST(json_extract(profile, '$.bytes') AS integer), 0) AS bytes FROM aic_profiles";

    private const string SQLITE_LIST = self::SQLITE_ROWS . " WHERE (? = '' OR instr(path, ?) > 0)"
        . " AND (? = '' OR json_extract(profile, '$.kind') = ?) AND (? = 0 OR status = ?)"
        . ' ORDER BY created_at DESC, id DESC LIMIT 100';

    private const string SQLITE_NEWER = self::SQLITE_ROWS . " WHERE json_extract(profile, '$.browser') = ?"
        . ' AND (created_at, id) >= (SELECT created_at, id FROM aic_profiles WHERE id = ?)'
        . ' ORDER BY created_at, id LIMIT 20';

    private const string SQLITE_VIEW = "SELECT coalesce(json_extract(profile, '$.handler'), '') AS handler,"
        . " coalesce(json_extract(profile, '$.user'), '') AS user_id,"
        . " coalesce(CAST(json_extract(profile, '$.microseconds.middleware') AS integer), 0) AS middleware,"
        . " coalesce(CAST(json_extract(profile, '$.microseconds.handler') AS integer), 0) AS handled,"
        . " coalesce(CAST(json_extract(profile, '$.microseconds.render') AS integer), 0) AS render,"
        . " coalesce(json_extract(profile, '$.body'), '') AS body, coalesce(json_extract(profile, '$.query'), '') AS query"
        . ' FROM aic_profiles WHERE id = ?';

    private const string SQLITE_STATEMENTS = "SELECT coalesce(json_extract(e.value, '$.sql'), '') AS sql,"
        . " coalesce(CAST(json_extract(e.value, '$.microseconds') AS integer), 0) AS microseconds,"
        . " coalesce(CAST(json_extract(e.value, '$.rows') AS integer), 0) AS row_count"
        . " FROM aic_profiles, json_each(aic_profiles.profile, '$.statements') AS e"
        . ' WHERE aic_profiles.id = ? ORDER BY e.key';

    private const string SQLITE_COMPONENTS = "SELECT coalesce(json_extract(e.value, '$.path'), '') AS path,"
        . " coalesce(json_extract(e.value, '$.component'), '') AS component,"
        . " coalesce(CAST(json_extract(e.value, '$.microseconds') AS integer), 0) AS microseconds"
        . " FROM aic_profiles, json_each(aic_profiles.profile, '$.components') AS e"
        . ' WHERE aic_profiles.id = ? ORDER BY e.key';

    private const string SQLITE_CALLS = "SELECT coalesce(json_extract(e.value, '$.method'), '') AS method,"
        . " coalesce(json_extract(e.value, '$.url'), '') AS url,"
        . " coalesce(CAST(json_extract(e.value, '$.status') AS integer), 0) AS status,"
        . " coalesce(CAST(json_extract(e.value, '$.microseconds') AS integer), 0) AS microseconds"
        . " FROM aic_profiles, json_each(coalesce(json_extract(aic_profiles.profile, '$.calls'), '[]')) AS e"
        . ' WHERE aic_profiles.id = ? ORDER BY e.key';

    private const string SQLITE_TEXTS = 'SELECT e.key AS key, e.value AS value FROM aic_profiles,'
        . " json_each(coalesce(json_extract(aic_profiles.profile, '$.' || ?), '{}')) AS e"
        . ' WHERE aic_profiles.id = ? ORDER BY e.key';

    private const string SQLITE_NAMES = 'SELECT e.value AS value FROM aic_profiles,'
        . " json_each(coalesce(json_extract(aic_profiles.profile, '$.' || ?), '[]')) AS e"
        . ' WHERE aic_profiles.id = ? ORDER BY e.key';

    private const string SQLITE_PREVIOUS = 'SELECT p.id FROM aic_profiles p, aic_profiles c WHERE c.id = ?'
        . " AND coalesce(json_extract(c.profile, '$.browser'), '') <> ''"
        . " AND json_extract(p.profile, '$.browser') = json_extract(c.profile, '$.browser')"
        . ' AND (p.created_at, p.id) < (c.created_at, c.id) ORDER BY p.created_at DESC, p.id DESC LIMIT 1';

    private const string SQLITE_FULL = "SELECT coalesce(CAST(json_extract(profile, '$.bytes') AS integer), 0) AS bytes FROM aic_profiles"
        . " WHERE path = ? AND coalesce(json_extract(profile, '$.tessera.\"Tessera-Request\"'), '') = ''"
        . " AND coalesce(json_extract(profile, '$.answer.\"Content-Type\"'), '') LIKE 'text/html%'"
        . ' ORDER BY created_at DESC, id DESC LIMIT 1';

    private const string SQLITE_PRUNE = 'DELETE FROM aic_profiles WHERE id IN'
        . ' (SELECT id FROM aic_profiles ORDER BY created_at DESC, id DESC LIMIT -1 OFFSET 500)';

    /**
     * Every query in Postgres's SQL, by the case's name.
     */
    private const array POSTGRES = [
        'Calls' => self::POSTGRES_CALLS,
        'Components' => self::POSTGRES_COMPONENTS,
        'Full' => self::POSTGRES_FULL,
        'List' => self::POSTGRES_LIST,
        'Names' => self::POSTGRES_NAMES,
        'Newer' => self::POSTGRES_NEWER,
        'Previous' => self::POSTGRES_PREVIOUS,
        'Prune' => self::POSTGRES_PRUNE,
        'Rows' => self::POSTGRES_ROWS,
        'Statements' => self::POSTGRES_STATEMENTS,
        'Texts' => self::POSTGRES_TEXTS,
        'View' => self::POSTGRES_VIEW,
    ];

    /**
     * Every query in SQLite's SQL, by the case's name.
     */
    private const array SQLITE = [
        'Calls' => self::SQLITE_CALLS,
        'Components' => self::SQLITE_COMPONENTS,
        'Full' => self::SQLITE_FULL,
        'List' => self::SQLITE_LIST,
        'Names' => self::SQLITE_NAMES,
        'Newer' => self::SQLITE_NEWER,
        'Previous' => self::SQLITE_PREVIOUS,
        'Prune' => self::SQLITE_PRUNE,
        'Rows' => self::SQLITE_ROWS,
        'Statements' => self::SQLITE_STATEMENTS,
        'Texts' => self::SQLITE_TEXTS,
        'View' => self::SQLITE_VIEW,
    ];

    /**
     * @param ProfileQuery   $profileQuery   A query.
     * @param DatabaseDriver $databaseDriver The database it runs on.
     *
     * @return string The query in that database's SQL.
     */
    public function sql(ProfileQuery $profileQuery, DatabaseDriver $databaseDriver): string
    {
        $queries = $databaseDriver === DatabaseDriver::Sqlite
            ? self::SQLITE
            : self::POSTGRES;

        return $queries[$profileQuery->name];
    }
}
