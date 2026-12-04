<?php

declare(strict_types=1);

namespace Gates\Application;

use PDO;
use PDOException;

use function copy;
use function is_file;
use function unlink;

/**
 * The SQLite pass's starting file (#395): gate:23 sends every step to the PHP
 * site and then every step to the compiled site, so on a fresh SQLite file
 * (#372) the compiled run would start on what the PHP run wrote. A Postgres
 * database is shared and already in steady state; a SQLite file is copied
 * before the PHP run and put back before the compiled run, so both start alike,
 * keeping the profiles the PHP run wrote for the profiled pass to read. The
 * pass's stored files go back with it (#397).
 */
final readonly class NativeSiteSqliteStart
{
    /**
     * @param NativeSiteSqliteStorage $nativeSiteSqliteStorage The pass's stored files.
     */
    public function __construct(
        private NativeSiteSqliteStorage $nativeSiteSqliteStorage,
    ) {
    }

    /**
     * @param array<string, string> $env  The sites' environment.
     * @param string                $root The app's root, whose stored files are kept too.
     *
     * @throws PDOException When the file cannot be read or a copy written.
     *
     * @return string The copy of the file both runs start from; empty when the sites run on Postgres.
     */
    public function keep(array $env, string $root): string
    {
        $path = self::path($env);

        if ($path === '') {
            return '';
        }

        $copy = $path . '.start';
        self::copied($path, $copy);

        if (!$this->nativeSiteSqliteStorage->keep($root, $copy . '-storage')) {
            throw new PDOException('gate:23 could not copy ' . $root . NativeSiteSqliteStorage::STORAGE . '.');
        }

        return $copy;
    }

    /**
     * @param array<string, string> $env  The sites' environment.
     * @param string                $root The app's root, whose stored files go back too.
     * @param string                $copy The copy `keep()` made; empty when there is none.
     *
     * @throws PDOException When a file cannot be read or written.
     *
     * @return bool Whether the file and the stored files are as the copy left them, with the profiles the PHP run
     *              kept (#234), which the profiled pass reads after both runs; true with no copy to put back.
     */
    public function restore(array $env, string $root, string $copy): bool
    {
        $path = self::path($env);

        if ($copy === '' || $path === '') {
            return true;
        }

        if (!$this->nativeSiteSqliteStorage->restore($root, $copy . '-storage')) {
            return false;
        }

        $ran = $path . '.ran';
        self::copied($path, $ran);

        foreach ([$path, $path . '-wal', $path . '-shm'] as $file) {
            self::remove($file);
        }

        if (!copy($copy, $path)) {
            return false;
        }

        self::profiles($path, $ran);
        self::remove($ran);

        return true;
    }

    /**
     * @param string $path The restored file.
     * @param string $ran  The copy of the file as the PHP run left it.
     *
     * @throws PDOException When a file cannot be read or written.
     */
    private static function profiles(string $path, string $ran): void
    {
        $pdo = self::connect($path);
        $pdo->exec('ATTACH DATABASE ' . $pdo->quote($ran) . ' AS ran');

        $kept = $pdo->query("SELECT 1 FROM ran.sqlite_master WHERE type = 'table' AND name = 'aic_profiles'");

        $found = $kept !== false && $kept->fetchColumn() !== false;

        if ($kept !== false) {
            $kept->closeCursor();
        }

        if ($found) {
            $pdo->exec('INSERT INTO main.aic_profiles SELECT * FROM ran.aic_profiles');
        }

        $pdo->exec('DETACH DATABASE ran');
    }

    /**
     * @param string $path A SQLite file.
     *
     * @throws PDOException When it cannot be opened.
     *
     * @return PDO A connection to it that throws on an error.
     */
    private static function connect(string $path): PDO
    {
        return new PDO('sqlite:' . $path, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    }

    /**
     * Copy a SQLite file whole: its write-ahead log folded in first, so the copy needs no SQL the app's own
     * functions (a `REGEXP` check) would have to run.
     *
     * @param string $path The file.
     * @param string $copy Where its copy goes; replaced when it is there.
     *
     * @throws PDOException When the file cannot be read or the copy written.
     */
    private static function copied(string $path, string $copy): void
    {
        self::remove($copy);
        $pdo = self::connect($path);
        $pdo->exec('PRAGMA wal_checkpoint(TRUNCATE)');
        unset($pdo);

        if (!copy($path, $copy)) {
            throw new PDOException('gate:23 could not copy ' . $path . ' to ' . $copy . '.');
        }
    }

    /**
     * @param array<string, string> $env The sites' environment.
     *
     * @return string The SQLite file the sites run on; empty when they run on Postgres.
     */
    private static function path(array $env): string
    {
        return ($env['AIC_DB'] ?? '') === 'sqlite'
            ? $env['AIC_DB_PATH'] ?? ''
            : '';
    }

    /**
     * @param string $file A file to remove, when it is there.
     */
    private static function remove(string $file): void
    {
        if (!is_file($file)) {
            return;
        }

        unlink($file);
    }
}
