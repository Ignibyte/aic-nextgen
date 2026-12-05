<?php

declare(strict_types=1);

namespace Gates\Application;

use Gates\Domain\ProcessRunner;

use function file_exists;
use function is_dir;
use function mkdir;
use function rename;

/**
 * The SQLite pass's stored files (#397): `PublicFiles` and `PrivateFiles`
 * keep files under the app's `var/storage/`, often by a row's id, and a fresh
 * SQLite file hands out the same ids every run. The pass moves the app's
 * storage aside and runs on an empty one, which `NativeSiteSqliteStart` puts
 * back between the PHP and compiled runs with the database file, so no file a
 * run stored is there for the next one; the app's own files come back after it.
 */
final readonly class NativeSiteSqliteStorage
{
    /**
     * The app's stored files, from its root.
     */
    public const string STORAGE = '/var/storage';

    /**
     * Where the app's stored files wait while the pass runs, from its root.
     */
    public const string KEPT = '/.native-site/storage.kept';

    /**
     * @param ProcessRunner $processRunner Copies and removes trees.
     */
    public function __construct(
        private ProcessRunner $processRunner,
    ) {
    }

    /**
     * @param string $root The app's root.
     *
     * @return bool Whether the pass now runs on an empty storage, the app's own aside; false when an earlier pass
     *              left the app's files aside (its storage.kept is the app's: put it back by hand) or a move failed.
     */
    public function aside(string $root): bool
    {
        $storage = $root . self::STORAGE;

        if (file_exists($root . self::KEPT)) {
            return false;
        }

        if (is_dir($storage) && !rename($storage, $root . self::KEPT)) {
            return false;
        }

        return mkdir($storage, 0o775, true);
    }

    /**
     * Put the app's stored files back after the pass, whatever came of it.
     *
     * @param string $root The app's root.
     *
     * @return bool Whether the app's storage is its own again.
     */
    public function back(string $root): bool
    {
        if (!file_exists($root . self::KEPT)) {
            return true;
        }

        $this->removed($root . self::STORAGE);

        return rename($root . self::KEPT, $root . self::STORAGE);
    }

    /**
     * @param string $root The app's root.
     * @param string $copy Where the pass's storage as it stands is copied; replaced when it is there.
     *
     * @return bool Whether the copy was made; an app that has stored nothing yet gets an empty storage first (#403).
     */
    public function keep(string $root, string $copy): bool
    {
        $this->removed($copy);

        if (!is_dir($root . self::STORAGE) && !mkdir($root . self::STORAGE, 0o775, true)) {
            return false;
        }

        return $this->processRunner->run(['cp', '-a', '--', $root . self::STORAGE, $copy])->exitCode === 0;
    }

    /**
     * @param string $root The app's root.
     * @param string $copy The copy `keep()` made.
     *
     * @return bool Whether the pass's storage is as the copy left it.
     */
    public function restore(string $root, string $copy): bool
    {
        $this->removed($root . self::STORAGE);

        return $this->processRunner->run(['cp', '-a', '--', $copy, $root . self::STORAGE])->exitCode === 0;
    }

    /**
     * @param string $path A tree to remove, when it is there.
     */
    private function removed(string $path): void
    {
        if (!file_exists($path)) {
            return;
        }

        $this->processRunner->run(['rm', '-rf', '--', $path]);
    }
}
