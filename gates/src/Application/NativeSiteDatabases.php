<?php

declare(strict_types=1);

namespace Gates\Application;

use InvalidArgumentException;

use function array_key_exists;
use function get_object_vars;
use function is_array;
use function is_string;

/**
 * What the script says about the databases gate:23 runs on (#372): whether it asks for a second pass on a fresh
 * SQLite file (`"sqlite": true`), and the names of the steps that need a form only Postgres has (`"postgres"`),
 * which that pass skips.
 */
final readonly class NativeSiteDatabases
{
    /**
     * @param NativeSiteDocument $nativeSiteDocument Reads the script.
     */
    public function __construct(
        private NativeSiteDocument $nativeSiteDocument = new NativeSiteDocument(),
    ) {
    }

    /**
     * @param string $root The project's root.
     *
     * @throws InvalidArgumentException When the script is not a JSON object.
     *
     * @return bool Whether the script asks for the SQLite pass.
     */
    public function sqlite(string $root): bool
    {
        return (get_object_vars($this->nativeSiteDocument->read($root))['sqlite'] ?? false) === true;
    }

    /**
     * @param string $root The project's root.
     *
     * @throws InvalidArgumentException When the script is not a JSON object.
     *
     * @return list<string> The names of the steps the SQLite pass skips.
     */
    public function postgres(string $root): array
    {
        return $this->names($root, 'postgres');
    }

    /**
     * @param string $root The project's root.
     *
     * @throws InvalidArgumentException When the script is not a JSON object.
     *
     * @return list<string> The kept looks the SQLite pass skips (#379): each a spec path or a folder prefix under the
     *                      root, such as `tests/browser/` for all of them.
     */
    public function postgresLooks(string $root): array
    {
        return $this->names($root, 'postgresLooks');
    }

    /**
     * @param string $root The project's root.
     * @param string $key  A list of strings in the script.
     *
     * @throws InvalidArgumentException When the script is not a JSON object.
     *
     * @return list<string> Its strings; none when it is absent or not a list.
     */
    private function names(string $root, string $key): array
    {
        $fields = get_object_vars($this->nativeSiteDocument->read($root));

        if (!array_key_exists($key, $fields) || !is_array($fields[$key])) {
            return [];
        }

        $names = [];

        foreach ($fields[$key] as $name) {
            if (!is_string($name)) {
                continue;
            }

            $names[] = $name;
        }

        return $names;
    }
}
