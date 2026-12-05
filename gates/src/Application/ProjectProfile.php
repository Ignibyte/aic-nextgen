<?php

declare(strict_types=1);

namespace Gates\Application;

use Gates\Domain\BuildPaths;
use Gates\Domain\GateProfile;
use Gates\Domain\GateRoots;

use function array_filter;
use function array_map;
use function array_values;
use function dirname;
use function file_get_contents;
use function glob;
use function is_array;
use function is_dir;
use function is_file;
use function json_decode;
use function strlen;
use function substr;

/**
 * The project's profile and what its gates read (#130). AIC's own repository
 * holds `ignibyte/aic-gates` as source (`gates/composer.json` naming it), the test
 * `workflow:init` refuses on (#105); every other project is an app. An app
 * cannot claim AIC's profile: that needs the gates' source in its tree, and
 * then that source is analysed too.
 */
final readonly class ProjectProfile
{
    /**
     * What may sit outside `modules/` in an app, as `fnmatch` patterns: the app's shape and its root files.
     */
    private const array APP_SHELL = [
        // The code wiki the build writes from the surface and the code index (#108).
        'docs/wiki/*',
        // The app's settings, gate:23's steps among them (#130).
        'config/*',
        // serve.php, the one request the compiled site and php-fpm serve.
        'bootstrap/*',
        // index.php, the one entry (#167).
        'public/*',
        // The theme: its templates, its classes in src/, its assets and its front-end sources in frontend/ (#153, #167).
        'themes/*',
        // Everything the build writes: the generated wiring, the assets, the manifests (#26, #167).
        'build/*',
        // The console.
        'bin/aic',
        // The agent's commands, skills and hooks, and the workflow's pack and lock (#105).
        '.claude/*',
        // The made ledger: the workflow engine writes a row for each file a make creates in a run (#302, #401).
        '.aic/made.jsonl',
        // Native Codex instructions, roles and operator controls (#136).
        '.agents/skills/*',
        '.codex/agents/*',
        '.codex/config.toml',
        '.codex/hooks.json',
        '.codex/aic-workflow.lock',
        // The tickets a run works, in an app with the workflow installed (#105).
        'tickets/*',
        // The browser tests the app keeps, Playwright specs (#174).
        'tests/browser/*',
        // The app's own make kinds: each manifest and its templates, read by bin/aic make (#298).
        'scaffolds/*',
        // DDEV, the interpreted reference and Postgres.
        '.ddev/*',
        // Deployment recipes: FrankenPHP's Caddyfile and container (#222).
        'deploy/*',
        // The interpreted workers, each a Composer project of its own for queued work that does not compile (#335).
        'workers/*',
        // The root's own files, by exact name, so a stray file at the root fails: the docs, the manifests, and
        // the tools' stubs from ignibyte/aic-gates (#130). AGENTS.md holds the workflow's block (#105).
        'AGENTS.md',
        'captainhook.json',
        'CHANGELOG.md',
        'CLAUDE.md',
        'composer.json',
        'composer.lock',
        '.composer-require-checker.json',
        'deptrac.yaml',
        '.gitignore',
        // The license text (#222).
        'LICENSE',
        'package.json',
        'package-lock.json',
        'phpcs.xml.dist',
        'phpstan-architecture.neon',
        'phpstan.neon',
        'pint.json',
        'psalm.xml',
        'README.md',
        'rector.php',
        '.semgrepignore',
    ];

    /**
     * What AIC's repository adds to an app's shell.
     */
    private const array AIC_SHELL = [
        // ignibyte/aic-framework, in this repo; an app requires it as a package.
        'framework/*',
        // ignibyte/aic-workflow, the dev-only workflow (#100), in this repo; an app requires it for development.
        'workflow/*',
        // ignibyte/aic-gates, the gate suite, its entries, the build and the base configs (#116), in this repo.
        'gates/*',
        // ignibyte/aic-scaffold, the Composer plugin that writes an app's root files (#279), in this repo.
        'scaffold/*',
        // ignibyte/aic-project, the create-project template (#280): an app's starting tree, judged in the app it makes.
        'project/*',
        // The ticket script and the package split (#278).
        'bin/*.sh',
        // The release workflow that splits each package into its repository on a tag (#278).
        '.github/workflows/split.yml',
        'CONSTITUTION.md',
    ];

    /**
     * The folders in AIC's repository that hold an app's tree of their own, judged where it runs, in the app it
     * makes: the create-project template (#280). gate:26 reads their paths from the folder, by the app's rules.
     */
    private const array AIC_TEMPLATE_TREES = ['project/'];

    /**
     * The class tools' folders in AIC's own repository: the runtime, the gates, and the workflow with its rules and the
     * probe sweep's scenarios (#119).
     */
    private const array AIC_CLASS_ROOTS = [
        'framework/src',
        'modules',
        'themes',
        BuildPaths::GENERATED,
        'gates/src',
        'gates/architecture',
        'workflow/src',
        'workflow/rules',
        'workflow/probes/sweep',
        'scaffold/src',
    ];

    /**
     * The source folders phpcpd (gate:14) reads in AIC's own repository: the class roots but the workflow's rules and
     * probe scenarios.
     */
    private const array AIC_SOURCE_ROOTS = [
        'framework/src',
        'modules',
        'themes',
        BuildPaths::GENERATED,
        'gates/src',
        'gates/architecture',
        'workflow/src',
        'scaffold/src',
    ];

    /**
     * @param string $root The project's root.
     *
     * @return GateProfile `Aic` when the tree holds ignibyte/aic-gates' own source; `App` otherwise.
     */
    public function profile(string $root): GateProfile
    {
        $path = $root . '/gates/composer.json';
        $decoded = [is_file($path) ? json_decode((string) file_get_contents($path), true) : null];

        return is_array($decoded[0]) && ($decoded[0]['name'] ?? null) === 'ignibyte/aic-gates'
            ? GateProfile::Aic
            : GateProfile::App;
    }

    /**
     * @param string $root The project's root.
     *
     * @return list<string> The folders, each ending in `/`, that hold another app's tree; none in an app.
     */
    public function templateTrees(string $root): array
    {
        return $this->profile($root) === GateProfile::Aic
            ? self::AIC_TEMPLATE_TREES
            : [];
    }

    /**
     * @param string $root The project's root.
     *
     * @return GateRoots What its gates read. An interpreted worker's `src/` is a class and source root, never a
     *                   runtime or site root: it never compiles (#335).
     */
    public function roots(string $root): GateRoots
    {
        $workers = $this->workerSources($root);

        return $this->profile($root) === GateProfile::Aic
            ? new GateRoots(
                [...self::AIC_CLASS_ROOTS, ...$workers],
                [...self::AIC_SOURCE_ROOTS, ...$workers],
                ['AIC\\' => 'framework/src', 'App\\' => ['modules', 'themes', BuildPaths::GENERATED]],
                ['AIC\\' => 'framework/src', 'App\\' => ['modules', 'themes', BuildPaths::GENERATED]],
                ['composer.json', 'framework/composer.json', 'workflow/composer.json', 'scaffold/composer.json'],
                ['.claude/hooks', 'bin', 'gates/bin', 'workflow/bin', 'workflow/probes'],
                [...self::APP_SHELL, ...self::AIC_SHELL],
            )
            : new GateRoots(
                ['modules', 'themes', BuildPaths::GENERATED, ...$workers],
                ['modules', 'themes', BuildPaths::GENERATED, ...$workers],
                ['App\\' => ['modules', 'themes', BuildPaths::GENERATED]],
                ['AIC\\' => 'vendor/ignibyte/aic-framework/src', 'App\\' => ['modules', 'themes', BuildPaths::GENERATED]],
                ['composer.json'],
                ['.claude/hooks', 'bin'],
                self::APP_SHELL,
            );
    }

    /**
     * @param string $root The project's root.
     *
     * @return list<string> Each interpreted worker's folder, `workers/<name>`, where its composer.json is, sorted (#335).
     */
    public function workers(string $root): array
    {
        $manifests = glob($root . '/workers/*/composer.json');

        return array_map(
            static fn (string $manifest): string => substr(dirname($manifest), strlen($root) + 1),
            $manifests === false ? [] : $manifests,
        );
    }

    /**
     * @param string $root The project's root.
     *
     * @return list<string> Each worker's `src/` that is there.
     */
    private function workerSources(string $root): array
    {
        return array_values(array_filter(
            array_map(static fn (string $worker): string => $worker . '/src', $this->workers($root)),
            static fn (string $source): bool => is_dir($root . '/' . $source),
        ));
    }
}
