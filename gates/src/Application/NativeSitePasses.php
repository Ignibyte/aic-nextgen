<?php

declare(strict_types=1);

namespace Gates\Application;

use Gates\Domain\NativeSiteSetup;
use InvalidArgumentException;
use RuntimeException;

use function count;

/**
 * gate:23's passes after the plain steps: both socket servers opened (#32), the kept browser tests on the compiled
 * site (#174), whose pages may open a socket, the socket conversations played while every server still runs, then,
 * with every server stopped, the profiled steps on both sites started again with the profiler on (#234).
 */
final readonly class NativeSitePasses
{
    /**
     * @param NativeSiteBrowser      $nativeSiteBrowser      Runs the kept browser tests against the compiled site.
     * @param NativeSiteProfiledPass $nativeSiteProfiledPass The profiled pass.
     * @param NativeSiteSocketPass   $nativeSiteSocketPass   The socket pass.
     * @param NativeSiteScript       $nativeSiteScript       Reads the profiled steps.
     */
    public function __construct(
        private NativeSiteBrowser $nativeSiteBrowser,
        private NativeSiteProfiledPass $nativeSiteProfiledPass,
        private NativeSiteSocketPass $nativeSiteSocketPass,
        private NativeSiteScript $nativeSiteScript = new NativeSiteScript(),
    ) {
    }

    /**
     * Runs the browser tests and both passes: the browser tests answer how many ran and their failures, each pass
     * what it ran, its differences and its other findings.
     *
     * @param string          $root            Repo-root absolute path.
     * @param string          $workDir         The native site's work directory.
     * @param NativeSiteSetup $nativeSiteSetup Where the sites run.
     * @param string          $password        The gate user's password.
     * @param NativeSiteSites $nativeSiteSites The running sites, stopped here.
     *
     * @throws RuntimeException When the SQLite pass cannot start both runs on one file (#395).
     *
     * @return array{array{int, list<string>}, array{int, list<string>, list<string>}, array{int, list<string>,
     *     list<string>}} The browser tests, the profiled pass and the socket pass.
     */
    public function run(
        string $root,
        string $workDir,
        NativeSiteSetup $nativeSiteSetup,
        string $password,
        NativeSiteSites $nativeSiteSites,
    ): array {
        $opened = $this->nativeSiteSocketPass->open($root, $workDir, $nativeSiteSetup);
        $origin = 'http://127.0.0.1:' . $nativeSiteSetup->nativePort;
        $browser = $this->nativeSiteBrowser->findings($root, $origin, $nativeSiteSetup->env, $password);
        $sockets = $this->nativeSiteSocketPass->run($nativeSiteSetup, $opened);
        $nativeSiteSites->stop();

        return [$browser, $this->profiled($root, $workDir, $nativeSiteSetup, $password, $nativeSiteSites), $sockets];
    }

    /**
     * @param string          $root            Repo-root absolute path.
     * @param string          $workDir         The native site's work directory.
     * @param NativeSiteSetup $nativeSiteSetup Where the sites run.
     * @param string          $password        The gate user's password.
     * @param NativeSiteSites $nativeSiteSites Starts and stops the sites.
     *
     * @throws RuntimeException When the SQLite pass cannot start both runs on one file (#395).
     *
     * @return array{int, list<string>, list<string>} The profiled steps run, their differences and their other
     *                                                findings; nothing when the script names none.
     */
    private function profiled(
        string $root,
        string $workDir,
        NativeSiteSetup $nativeSiteSetup,
        string $password,
        NativeSiteSites $nativeSiteSites,
    ): array {
        try {
            $steps = $this->nativeSiteScript->profiled($root);
        } catch (InvalidArgumentException $invalidArgumentException) {
            return [0, [], ['PROFILED ' . $invalidArgumentException->getMessage()]];
        }

        if ($steps === []) {
            return [0, [], []];
        }

        [$differences, $findings] = $this->nativeSiteProfiledPass->run(
            $root,
            $workDir,
            $nativeSiteSetup,
            $steps,
            $password,
            $nativeSiteSites,
        );

        return [count($steps), $differences, $findings];
    }
}
