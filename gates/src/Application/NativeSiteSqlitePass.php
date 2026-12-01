<?php

declare(strict_types=1);

namespace Gates\Application;

use Gates\Domain\ProcessRunner;

use function is_file;
use function unlink;

/**
 * gate:23's second pass on SQLite (#372), when the script says `"sqlite": true`: a fresh file in the work
 * directory, migrated by the app's own `bin/aic migrate`, and the environment that points both sites at it.
 */
final readonly class NativeSiteSqlitePass
{
    /** The SQLite file, under the work directory. */
    public const string FILE = '.native-site/gate.sqlite';

    /**
     * @param ProcessRunner $processRunner Runs the app's console.
     * @param string        $php           The PHP binary.
     */
    public function __construct(
        private ProcessRunner $processRunner,
        private string $php,
    ) {
    }

    /**
     * @param string                $root The project's root.
     * @param array<string, string> $env  The gate's environment.
     *
     * @return array<string, string>|null The environment on a freshly migrated SQLite file; null when the
     *                                    migration failed.
     */
    public function migrated(string $root, array $env): ?array
    {
        $path = $root . '/' . self::FILE;

        foreach ([$path, $path . '-wal', $path . '-shm'] as $file) {
            if (!is_file($file)) {
                continue;
            }

            unlink($file);
        }

        $env['AIC_DB'] = 'sqlite';
        $env['AIC_DB_PATH'] = $path;
        $processResult = $this->processRunner->run([$this->php, $root . '/bin/aic', 'migrate'], $root, $env);

        return $processResult->exitCode === 0
            ? $env
            : null;
    }
}
