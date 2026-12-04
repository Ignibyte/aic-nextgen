<?php

declare(strict_types=1);

use Gates\Application\BrowserLook;
use Gates\Application\BrowserTests;
use Gates\Application\GateConsole;
use Gates\Application\GateUser;
use Gates\Application\NativeSiteAnchors;
use Gates\Application\NativeSiteBrowser;
use Gates\Application\NativeSiteBuilder;
use Gates\Application\NativeSiteComparer;
use Gates\Application\NativeSiteDatabases;
use Gates\Application\NativeSiteGate;
use Gates\Application\NativeSitePasses;
use Gates\Application\NativeSiteProfiledPass;
use Gates\Application\NativeSiteScript;
use Gates\Application\NativeSiteServe;
use Gates\Application\NativeSiteSites;
use Gates\Application\NativeSiteSocketPass;
use Gates\Application\NativeSiteSqlitePass;
use Gates\Application\NativeSiteSqliteStart;
use Gates\Application\NativeSiteSqliteStorage;
use Gates\Application\NativeToolchain;
use Gates\Infrastructure\ElephcLocation;
use Gates\Infrastructure\GatesPackage;
use Gates\Infrastructure\LocalNativeSiteSetup;
use Gates\Infrastructure\ProcServerLauncher;
use Gates\Infrastructure\ProjectRoot;
use Gates\Infrastructure\StreamHttpClient;
use Gates\Infrastructure\SystemProcessRunner;
use Gates\Infrastructure\WebSocketPlayer;

require __DIR__ . '/project.php';

/*
 * gate:23 — the native site; with `serve [port]`, `composer run native:serve`;
 * with `browser [--base-url=<url>] [<spec>…]`, `vendor/bin/aic-gate browser` (#174).
 *
 * The environment is read here, at the boundary: the compiler is ELEPHC_BIN,
 * tools/elephc or the first elephc on PATH, it gets gate:21's caches, and the database
 * is the PG* environment or DDEV's published port. Serve mode builds the
 * compiled site and runs it on 127.0.0.1 (port 8090 by default) until
 * interrupted, for a browser.
 */
$root = (new ProjectRoot())->path();
$env = getenv();
$elephcLocation = new ElephcLocation();
$elephc = $elephcLocation->compiler($env, $root);
$env['ELEPHC_NATIVE_CACHE'] = $elephcLocation->nativeCache($env);
$env['XDG_CACHE_HOME'] = $root . '/.native-gate/.cache';

$processRunner = new SystemProcessRunner();
$toolchain = new NativeToolchain(
    $processRunner,
    $elephc,
    $env,
);
$setup = (new LocalNativeSiteSetup($processRunner))->read($env, $root);

$package = (new GatesPackage())->path();
$builder = new NativeSiteBuilder($toolchain, $package);
$browserTests = new BrowserTests($processRunner, $package);
$gateUser = new GateUser($processRunner, $toolchain->phpPath());

$arguments = $argv ?? [];

if (($arguments[1] ?? '') === 'browser') {
    exit((new BrowserLook($browserTests, $gateUser))->run($root, $setup, array_slice($arguments, 2)));
}

if (($arguments[1] ?? '') !== 'serve') {
    $comparer = new NativeSiteComparer(
        new StreamHttpClient(),
        new NativeSiteAnchors(new StreamHttpClient()),
        new GateConsole($processRunner, $toolchain->phpPath()),
        new NativeSiteSqliteStart(new NativeSiteSqliteStorage($processRunner)),
    );
    $browser = new NativeSiteBrowser($browserTests);
    $sites = new NativeSiteSites($toolchain, new ProcServerLauncher(), $package);
    $gate = new NativeSiteGate(
        $toolchain,
        $builder,
        $sites,
        $comparer,
        $gateUser,
        new NativeSitePasses(
            $browser,
            new NativeSiteProfiledPass($comparer, $browser),
            new NativeSiteSocketPass($builder, $sites, new WebSocketPlayer()),
        ),
    );

    $exitCode = $gate->run($root, $setup);

    if (
        $exitCode !== 0
        || !is_file($root . '/' . NativeSiteScript::PATH)
        || !(new NativeSiteDatabases())->sqlite($root)
    ) {
        exit($exitCode);
    }

    $sqliteEnv = (new NativeSiteSqlitePass($processRunner, $toolchain->phpPath()))->migrated($root, $env);

    if ($sqliteEnv === null) {
        file_put_contents('php://stderr', 'gate:23 — the SQLite pass: bin/aic migrate failed on ' . NativeSiteSqlitePass::FILE . ".\n");
        exit(1);
    }

    $storage = new NativeSiteSqliteStorage($processRunner);

    if (!$storage->aside($root)) {
        file_put_contents('php://stderr', 'gate:23 — the SQLite pass: var/storage could not be moved aside; if '
            . ltrim(NativeSiteSqliteStorage::KEPT, '/') . " is there, an earlier pass left the app's files in it: put them back.\n");
        exit(1);
    }

    file_put_contents(
        'php://stdout',
        'gate:23 — the SQLite pass, on a fresh ' . NativeSiteSqlitePass::FILE . " and an empty var/storage:\n",
    );

    try {
        $exitCode = $gate->run($root, (new LocalNativeSiteSetup($processRunner))->read($sqliteEnv, $root));
    } finally {
        $back = $storage->back($root);
    }

    if (!$back) {
        file_put_contents('php://stderr', "gate:23 — the SQLite pass could not put the app's var/storage back from "
            . ltrim(NativeSiteSqliteStorage::KEPT, '/') . ".\n");
        exit(1);
    }

    exit($exitCode);
}

$port = $arguments[2] ?? '';

exit((new NativeSiteServe($builder))->serve($root, $setup, preg_match('/^\\d+$/', $port) === 1 ? $port : '8090'));
