<?php

declare(strict_types=1);

namespace AIC\Profiler\Application;

use AIC\Database\Contracts\Database;
use AIC\Database\Contracts\QueryException;
use AIC\Database\Contracts\Row;
use AIC\HttpClient\Contracts\OutboundCall;
use AIC\Profiler\Domain\ComponentRecord;
use AIC\Profiler\Domain\ProfileQuery;
use AIC\Profiler\Domain\StatementRecord;

/**
 * Reads one kept profile's lists for the profiler's detail page (#230), each
 * expanded by Postgres from the stored JSON in the order it was kept.
 */
final readonly class ProfileParts
{
    /**
     * @param Database $database The database.
     * @param string   $id       A profile's id.
     *
     * @throws QueryException When the table cannot be read.
     *
     * @return list<StatementRecord> Its statements.
     */
    public function statements(Database $database, string $id): array
    {
        $statements = [];

        foreach ($database->fetchAll((new ProfileQueries())->sql(ProfileQuery::Statements, $database->driver()), [$id]) as $row) {
            $statements[] = new StatementRecord($row->string('sql'), $row->int('microseconds'), $row->int('row_count'));
        }

        return $statements;
    }

    /**
     * @param Database $database The database.
     * @param string   $id       A profile's id.
     *
     * @throws QueryException When the table cannot be read.
     *
     * @return list<ComponentRecord> Its templates.
     */
    public function components(Database $database, string $id): array
    {
        $components = [];

        foreach ($database->fetchAll((new ProfileQueries())->sql(ProfileQuery::Components, $database->driver()), [$id]) as $row) {
            $components[] = new ComponentRecord($row->string('path'), $row->string('component'), $row->int('microseconds'));
        }

        return $components;
    }

    /**
     * @param Database $database The database.
     * @param string   $id       A profile's id.
     *
     * @throws QueryException When the table cannot be read.
     *
     * @return list<OutboundCall> Its calls to upstreams (#305), in order; none for a profile kept before them.
     */
    public function calls(Database $database, string $id): array
    {
        $calls = [];

        foreach ($database->fetchAll((new ProfileQueries())->sql(ProfileQuery::Calls, $database->driver()), [$id]) as $row) {
            $calls[] = new OutboundCall($row->string('method'), $row->string('url'), $row->int('status'), $row->int('microseconds'));
        }

        return $calls;
    }

    /**
     * @param Database $database The database.
     * @param string   $id       A profile's id.
     * @param string   $member   An object member of strings: `tessera` or `answer`.
     *
     * @throws QueryException When the table cannot be read.
     *
     * @return array<string, string> Its strings, by name.
     */
    public function texts(Database $database, string $id, string $member): array
    {
        $texts = [];

        foreach ($database->fetchAll((new ProfileQueries())->sql(ProfileQuery::Texts, $database->driver()), [$member, $id]) as $row) {
            $texts[$row->string('key')] = $row->string('value');
        }

        return $texts;
    }

    /**
     * @param Database $database The database.
     * @param string   $id       A profile's id.
     * @param string   $member   A list member of strings: `headers` or `fields`.
     *
     * @throws QueryException When the table cannot be read.
     *
     * @return list<string> Its names, in order.
     */
    public function names(Database $database, string $id, string $member): array
    {
        $names = [];

        foreach ($database->fetchAll((new ProfileQueries())->sql(ProfileQuery::Names, $database->driver()), [$member, $id]) as $row) {
            $names[] = $row->string('value');
        }

        return $names;
    }

    /**
     * @param Database $database The database.
     * @param string   $id       A profile's id.
     *
     * @throws QueryException When the table cannot be read.
     *
     * @return string The id of the same browser's request just before it; empty for none.
     */
    public function previous(Database $database, string $id): string
    {
        $row = $database->fetchAll((new ProfileQueries())->sql(ProfileQuery::Previous, $database->driver()), [$id])->first();

        return $row instanceof Row
            ? $row->string('id')
            : '';
    }

    /**
     * @param Database $database The database.
     * @param string   $path     A path.
     *
     * @throws QueryException When the table cannot be read.
     *
     * @return int The newest whole-document answer for it, in bytes; 0 for none.
     */
    public function fullBytes(Database $database, string $path): int
    {
        $row = $database->fetchAll((new ProfileQueries())->sql(ProfileQuery::Full, $database->driver()), [$path])->first();

        return $row instanceof Row
            ? $row->int('bytes')
            : 0;
    }
}
