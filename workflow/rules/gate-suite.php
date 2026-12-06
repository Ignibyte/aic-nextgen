<?php

declare(strict_types=1);

/*
 * House rule gate-suite (#104): a run leaves the gate suite as it began, but
 * for the lines a new module needs.
 *
 * It reads its aic.house-rule/1 input on stdin and judges the changed paths
 * that configure or implement a gate. Any change under gates/ (ignibyte/aic-gates in
 * this repo: the runner, the entries, the build, the code and the base configs,
 * #116), to a gate entry at the root, or to a tool's configuration breaks; in
 * phpcs.xml.dist only an added `<element key="modules/<m>/src" value="App\<M>"/>`
 * holds, and a removed one whose module the run deleted (its
 * `modules/<m>/<m>.module.php`, #415), since gate:30 holds the file to the
 * modules that exist; in config/native-site.json, gate:23's steps, a removed or changed
 * line breaks and an added one holds, so a run may add its new route's step
 * (#130); in composer.json only the keys the suite owns are compared (the
 * scripts, captainhook's settings, the allowed plugins, the ignibyte/aic-gates
 * constraint), so a module's PSR-4 line and a dependency stay free (gates 0 to
 * 4 judge those). Exit 0 holds, 1 breaks (each reason a line), 4 when no such
 * path changed, 3 when the input cannot be read.
 */

$input = json_decode((string) file_get_contents('php://stdin'));

$fields = $input instanceof stdClass
    ? get_object_vars($input)
    : [];
$changes = [$fields['changed'] ?? null];

if (!$input instanceof stdClass || !is_array($changes[0])) {
    file_put_contents('php://stderr', "gate-suite: the input is not an aic.house-rule/1 object.\n");

    exit(3);
}

$fixed = [
    'phpstan.neon', 'phpstan-architecture.neon', 'psalm.xml', 'deptrac.yaml', 'pint.json', 'rector.php', 'captainhook.json',
];
// composer.json's keys the suite owns, each a path into the decoded object (#116): its scripts, captainhook's
// settings, the plugins it allows, and the ignibyte/aic-gates constraint.
$owned = [
    ['scripts'], ['scripts-descriptions'], ['extra', 'captainhook'], ['config', 'allow-plugins'], ['require-dev', 'ignibyte/aic-gates'],
];
$at = static fn (mixed $value, string $key): mixed => is_array($value)
    ? $value[$key] ?? null
    : null;
$read = static fn (mixed $file): string => is_string($file) && is_file($file)
    ? (string) file_get_contents($file)
    : '';
$lines = static fn (string $text): array => array_count_values(array_map(trim(...), explode("\n", $text)));
$breaks = [];
$examined = 0;
// How the PHPCS root of each module the run deleted begins (#415): a change to `modules/<m>/<m>.module.php` with
// no head.
$gone = [];

foreach (array_keys($changes[0]) as $changeAt) {
    $change = [$changes[0][$changeAt]];
    $fields = $change[0] instanceof stdClass
        ? get_object_vars($change[0])
        : [];
    $pathValue = [$fields['path'] ?? null];
    $module = is_string($pathValue[0])
        ? basename(dirname($pathValue[0]))
        : '';

    if (
        $module === ''
        || !array_key_exists('head', $fields)
        || $fields['head'] !== null
        || $pathValue[0] !== 'modules/' . $module . '/' . $module . '.module.php'
    ) {
        continue;
    }

    $gone[] = '<element key="modules/' . $module . '/src" value="App\\';
}

foreach (array_keys($changes[0]) as $changeAt) {
    $change = [$changes[0][$changeAt]];
    $pathValue = [$change[0] instanceof stdClass ? get_object_vars($change[0])['path'] ?? null : null];
    $path = is_string($pathValue[0])
        ? $pathValue[0]
        : '';
    $base = $change[0] instanceof stdClass
        ? $read($change[0]->base ?? null)
        : '';
    $head = $change[0] instanceof stdClass
        ? $read($change[0]->head ?? null)
        : '';

    if (in_array($path, $fixed, true) || str_starts_with($path, 'bin/gate-') || str_starts_with($path, 'gates/')) {
        $examined += 1;
        $breaks[] = $path . ' configures or implements a gate, and the run changed it.';

        continue;
    }

    if ($path === 'phpcs.xml.dist') {
        $examined += 1;
        $before = $lines($base);
        $after = $lines($head);

        foreach ($before as $line => $count) {
            if (!(($after[$line] ?? 0) < $count)) {
                continue;
            }

            if (array_any($gone, static fn (string $root): bool => str_starts_with($line, $root))) {
                continue;
            }

            $breaks[] = 'phpcs.xml.dist lost the line "' . $line . '"; only a root of a module the run deleted may go.';
        }

        foreach ($after as $line => $count) {
            $added = ($before[$line] ?? 0) < $count;

            if (
                !$added
                || preg_match('#^<element key="modules/[a-z0-9_-]+/src" value="App\\\\[A-Za-z0-9]+"/>$#', $line) === 1
            ) {
                continue;
            }

            $breaks[] = 'phpcs.xml.dist gained "' . $line . '"; only a module\'s root may be added.';
        }

        continue;
    }

    if ($path === 'config/native-site.json') {
        $examined += 1;
        $steps = static fn (string $text): array => array_count_values(array_map(
            static fn (string $line): string => rtrim(trim($line), ','),
            explode("\n", $text),
        ));
        $before = $steps($base);
        $after = $steps($head);

        foreach ($before as $line => $count) {
            if (!(($after[$line] ?? 0) < $count)) {
                continue;
            }

            $breaks[] = 'config/native-site.json lost or changed the line "' . $line . '"; a run may only add steps.';
        }

        continue;
    }

    if ($path !== 'composer.json') {
        continue;
    }

    $examined += 1;
    $before = [json_decode($base, true)];
    $after = [json_decode($head, true)];

    foreach ($owned as $keys) {
        $was = $before;
        $now = $after;

        foreach ($keys as $key) {
            $was = [$at($was[0], $key)];
            $now = [$at($now[0], $key)];
        }

        if ($was[0] === $now[0]) {
            continue;
        }

        $breaks[] = "composer.json's " . implode('.', $keys) . " changed: the gate suite is not the run's to change.";
    }
}

if ($examined === 0) {
    echo "no path that configures or implements a gate changed.\n";

    exit(4);
}

echo $breaks === []
    ? "the gate suite is as it began.\n"
    : implode("\n", $breaks) . "\n";

exit($breaks === [] ? 0 : 1);
