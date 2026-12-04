<?php

declare(strict_types=1);

namespace Gates\Application;

use Gates\Domain\CompilerOutput;
use Gates\Domain\NativeSiteAnswer;
use Gates\Domain\NativeSiteSetup;
use Gates\Domain\NativeSiteStep;
use InvalidArgumentException;
use RuntimeException;

use function array_map;
use function count;
use function fwrite;
use function is_file;
use function sprintf;

use const PHP_EOL;
use const STDERR;
use const STDOUT;

/**
 * gate:23 — the native site: the app compiled with `elephc --web` answers every
 * step of the script as the interpreted app does. Both sites run side by side
 * on local ports with the same environment. Every route opens a Postgres
 * session (#41), so when the app's database does not answer the whole gate defers, named,
 * before anything is built: two sites answering 500 alike prove nothing.
 */
final readonly class NativeSiteGate
{
    /**
     * The deferral line when the app's database does not answer, its address in place of `%s`.
     */
    private const string DEFERRAL = 'gate:23 — deferring the native site: the app\'s database does not answer at %s'
        . ' (bin/aic db:ping), and every route opens a Postgres session (#41).';

    /**
     * The failure line when no compiler is found, its path in place of `%s`.
     */
    private const string NO_COMPILER = 'gate:23 — elephc not found at %s (run vendor/bin/aic-gate tools, or set ELEPHC_BIN).';

    /**
     * @param NativeToolchain    $nativeToolchain    The compiler and host PHP.
     * @param NativeSiteBuilder  $nativeSiteBuilder  Builds the compiled site.
     * @param NativeSiteSites    $nativeSiteSites    Starts and stops the two sites.
     * @param NativeSiteComparer $nativeSiteComparer Sends the steps and compares the answers.
     * @param GateUser           $gateUser           Gives the signed-in steps their user.
     * @param NativeSitePasses   $nativeSitePasses   The kept browser tests (#174), the socket conversations (#32)
     *                                               and the profiled pass (#234).
     * @param NativeSiteScript   $nativeSiteScript   The steps.
     * @param NativeSiteHtml     $nativeSiteHtml     Lints the PHP site's HTML answers (#170).
     * @param NativeSiteCoverage $nativeSiteCoverage Finds the GET routes no step reaches (#171).
     */
    public function __construct(
        private NativeToolchain $nativeToolchain,
        private NativeSiteBuilder $nativeSiteBuilder,
        private NativeSiteSites $nativeSiteSites,
        private NativeSiteComparer $nativeSiteComparer,
        private GateUser $gateUser,
        private NativeSitePasses $nativeSitePasses,
        private NativeSiteScript $nativeSiteScript = new NativeSiteScript(),
        private NativeSiteHtml $nativeSiteHtml = new NativeSiteHtml(),
        private NativeSiteCoverage $nativeSiteCoverage = new NativeSiteCoverage(),
    ) {
    }

    /**
     * @param string          $root            Repo-root absolute path.
     * @param NativeSiteSetup $nativeSiteSetup Where the sites run.
     * @param resource        $stdout          Stream the summary is written to.
     * @param resource        $stderr          Stream failures are written to.
     *
     * @throws RuntimeException When the work directory cannot be written.
     *
     * @return int The exit code.
     */
    public function run(
        string $root,
        NativeSiteSetup $nativeSiteSetup,
        mixed $stdout = STDOUT,
        mixed $stderr = STDERR,
    ): int {
        if (!$this->nativeToolchain->isAvailable()) {
            fwrite($stderr, sprintf(self::NO_COMPILER, $this->nativeToolchain->compilerPath()) . PHP_EOL);

            return 1;
        }

        if (!is_file($root . '/' . NativeSiteScript::PATH) || !$nativeSiteSetup->reachable) {
            fwrite($stdout, $this->deferral($root, $nativeSiteSetup) . PHP_EOL);

            return 0;
        }

        $steps = $this->steps($root, $stderr, $nativeSiteSetup);
        $workDir = $root . '/.native-site';
        $processResult = $steps === []
            ? null
            : $this->nativeSiteBuilder->build($root, $workDir, $nativeSiteSetup->heapLimit());

        return match (true) {
            $processResult === null => 1,
            $processResult->exitCode !== 0 => $this->buildFailed($processResult->stdout, $processResult->stderr, $stderr),
            default => $this->compare($root, $workDir, $nativeSiteSetup, $steps, $stdout, $stderr),
        };
    }

    /**
     * @param string          $root            Repo-root absolute path.
     * @param resource        $stderr          Stream a bad script is reported to.
     * @param NativeSiteSetup $nativeSiteSetup Where the sites run: on SQLite, the Postgres-only steps are left out (#372).
     *
     * @return list<NativeSiteStep> The script's steps; none when it, its console lines included, is malformed, which is
     *                              reported.
     */
    private function steps(string $root, mixed $stderr, NativeSiteSetup $nativeSiteSetup): array
    {
        try {
            $this->nativeSiteScript->console($root);

            return $this->nativeSiteScript->steps($root, $nativeSiteSetup->sqlite());
        } catch (InvalidArgumentException $invalidArgumentException) {
            fwrite($stderr, 'gate:23 — ' . $invalidArgumentException->getMessage() . PHP_EOL);

            return [];
        }
    }

    /**
     * @param string $root Repo-root absolute path.
     *
     * @return list<list<string>> The script's console lines (#304); `steps()` reported a malformed list already, so none.
     */
    private function console(string $root): array
    {
        try {
            return $this->nativeSiteScript->console($root);
        } catch (InvalidArgumentException) {
            return [];
        }
    }

    /**
     * @param string          $root            Repo-root absolute path.
     * @param NativeSiteSetup $nativeSiteSetup Where the sites run.
     *
     * @return string Why the gate defers: no script (#130), or no database.
     */
    private function deferral(string $root, NativeSiteSetup $nativeSiteSetup): string
    {
        return is_file($root . '/' . NativeSiteScript::PATH)
            ? sprintf(self::DEFERRAL, $nativeSiteSetup->database)
            : 'gate:23 — deferring the native site: ' . NativeSiteScript::PATH . ' is missing; write the requests both sites must '
                . 'answer alike there (aic.native-site/1), one step a line.';
    }

    /**
     * Report a site that does not compile: the compiler's errors, then its first warnings (#264).
     *
     * @param string   $output What the build wrote to stdout.
     * @param string   $errors What the build wrote to stderr.
     * @param resource $stderr Stream failures are written to.
     *
     * @return int The exit code, 1.
     */
    private function buildFailed(string $output, string $errors, mixed $stderr): int
    {
        $compilerOutput = new CompilerOutput($output, $errors);
        fwrite($stderr, 'gate:23 — the site does not compile natively:' . PHP_EOL . $compilerOutput->report() . PHP_EOL);

        return 1;
    }

    /**
     * @param string               $root            Repo-root absolute path.
     * @param string               $workDir         Where the compiled site is.
     * @param NativeSiteSetup      $nativeSiteSetup Where the sites run.
     * @param list<NativeSiteStep> $steps           The script.
     * @param resource             $stdout          Stream the summary is written to.
     * @param resource             $stderr          Stream failures are written to.
     *
     * @throws RuntimeException When the SQLite pass cannot start both runs on one file (#395).
     *
     * @return int The exit code.
     */
    private function compare(
        string $root,
        string $workDir,
        NativeSiteSetup $nativeSiteSetup,
        array $steps,
        mixed $stdout,
        mixed $stderr,
    ): int {
        if (!$this->nativeSiteSites->start($root, $workDir, $nativeSiteSetup, $nativeSiteSetup->env)) {
            $this->nativeSiteSites->stop();
            fwrite($stderr, 'gate:23 — a site did not start; see ' . $workDir . '/php.log and native.log.' . PHP_EOL);

            return 1;
        }

        $password = $this->gateUser->create($root, $nativeSiteSetup->env, $this->console($root));
        $answers = $this->nativeSiteComparer->both($nativeSiteSetup, $steps, $password, $root, $nativeSiteSetup->env);
        [$browser, $profiled, $sockets] = $this->nativeSitePasses->run(
            $root,
            $workDir,
            $nativeSiteSetup,
            $password,
            $this->nativeSiteSites,
        );

        $unreached = $this->nativeSiteCoverage->unreached($root, $steps, $answers[0], $nativeSiteSetup->sqlite());

        return $this->judged($steps, $answers, $unreached, $browser, $profiled, $sockets, [$stdout, $stderr]);
    }

    /**
     * @param list<NativeSiteStep>                                  $steps     The script.
     * @param array{list<NativeSiteAnswer>, list<NativeSiteAnswer>} $answers   The PHP site's answers, then the compiled
     *                                                                         site's.
     * @param list<string>                                          $unreached Each GET route no step reaches (#171); none
     *                                                                         on the SQLite pass, which skips steps
     *                                                                         (#372).
     * @param array{int, list<string>}                              $browser   How many kept browser tests ran, and their
     *                                                                         failures.
     * @param array{int, list<string>, list<string>}                $profiled  The profiled pass (#234): its steps, its
     *                                                                         differences, its other findings.
     * @param array{int, list<string>, list<string>}                $sockets   The socket pass (#32): its conversations,
     *                                                                         their differences, its other findings.
     * @param array{resource, resource}                             $streams   Where the summary goes, then the failures.
     *
     * @return int The exit code.
     */
    private function judged(
        array $steps,
        array $answers,
        array $unreached,
        array $browser,
        array $profiled,
        array $sockets,
        array $streams,
    ): int {
        [$php, $native] = $answers;
        $differences = [...$this->nativeSiteComparer->differences($steps, $php, $native), ...$profiled[1], ...$sockets[1]];
        $findings = [
            ...self::prefixed('HTML ', $this->nativeSiteHtml->findings($steps, $php)),
            ...$unreached,
            ...$browser[1],
            ...$profiled[2],
            ...$sockets[2],
        ];
        self::passed($browser, $profiled, $sockets, $streams[0]);

        return $this->report($differences, $findings, count($steps), $streams[0], $streams[1]);
    }

    /**
     * @param list<string> $differences What the sites disagreed on.
     * @param list<string> $findings    What the PHP site's HTML answers break (#170), each GET route no step
     *                                  reaches (#171), and each kept browser test that fails (#174).
     * @param int          $run         How many steps ran.
     * @param resource     $stdout      Stream the summary is written to.
     * @param resource     $stderr      Stream failures are written to.
     *
     * @return int The exit code.
     */
    private function report(array $differences, array $findings, int $run, mixed $stdout, mixed $stderr): int
    {
        foreach ([...self::prefixed('DIFF ', $differences), ...$findings] as $line) {
            fwrite($stderr, 'gate:23 — ' . $line . PHP_EOL);
        }

        if ($differences !== [] || $findings !== []) {
            $summary = 'gate:23 — native site: %d difference(s) from PHP and %d other finding(s) over %d step(s).';
            fwrite($stderr, sprintf($summary, count($differences), count($findings), $run) . PHP_EOL);

            return 1;
        }

        $summary = 'gate:23 — native site: %d of %d step(s) answer as PHP does, reach every GET route, and their HTML passes the lint.';
        fwrite($stdout, sprintf($summary, $run, $run) . PHP_EOL);

        return 0;
    }

    /**
     * Names each pass that ran and held: the kept browser tests, the profiled steps, the socket conversations.
     *
     * @param array{int, list<string>}               $browser  The browser tests run, and their failures.
     * @param array{int, list<string>, list<string>} $profiled The profiled pass.
     * @param array{int, list<string>, list<string>} $sockets  The socket pass.
     * @param resource                               $stdout   Where the lines go.
     */
    private static function passed(array $browser, array $profiled, array $sockets, mixed $stdout): void
    {
        $lines = [
            [$browser[0], $browser[1], 'browser: %d kept test file(s) pass on the compiled site.'],
            [$profiled[0], [...$profiled[1], ...$profiled[2]], 'profiled: %d step(s) record the same profiles on both sites.'],
            [$sockets[0], [...$sockets[1], ...$sockets[2]], 'sockets: %d conversation(s) play alike on both socket servers.'],
        ];

        foreach ($lines as [$count, $failures, $line]) {
            if ($count === 0 || $failures !== []) {
                continue;
            }

            fwrite($stdout, sprintf('gate:23 — ' . $line . PHP_EOL, $count));
        }
    }

    /**
     * @param string       $prefix What each line starts with.
     * @param list<string> $lines  The lines.
     *
     * @return list<string> Each line after the prefix.
     */
    private static function prefixed(string $prefix, array $lines): array
    {
        return array_map(static fn (string $line): string => $prefix . $line, $lines);
    }
}
