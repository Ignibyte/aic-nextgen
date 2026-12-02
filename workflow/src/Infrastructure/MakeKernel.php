<?php

declare(strict_types=1);

namespace AIC\Workflow\Infrastructure;

use AIC\Controller\Contracts\Command;
use AIC\Workflow\Application\Make\MakeModuleCommand;
use AIC\Workflow\Application\Make\MakePolicyCommand;
use AIC\Workflow\Application\Make\ModuleFolders;
use AIC\Workflow\Application\ProjectFiles;

/**
 * The make commands (#122), dev-only like the rest of the workflow:
 * `make:module`, `make:page`, `make:api`, `make:component`, `make:block`,
 * `make:command`, `make:job`, `make:migration`, `make:theme`, `make:layout`,
 * `make:entity`, `make:policy` (#304), `make:worker` (#335), `make:job --worker` (#336) and the shapes (`make:enum`,
 * `make:exception`, `make:interface`, #319; `make:service`, `make:form`, `make:repository`, `make:value`,
 * #389), each writing files that pass
 * every gate and editing its module's manifest where it has one, then `make <kind>` and
 * `make:catalog` for the app's own scaffolds (#298). `CodeKernel` merges
 * them; gate:31 builds them over its in-memory files.
 */
final readonly class MakeKernel
{
    /**
     * This package's root, which the guard's protected paths name.
     */
    private const string PACKAGE = __DIR__ . '/../..';

    /**
     * @param string             $root          The project's root.
     * @param ProjectFiles|null  $projectFiles  The files to read and write; the project's on disk when null.
     * @param ModuleFolders|null $moduleFolders The modules there; those on disk when null.
     * @param bool               $watched       Whether the guard watches the makes and an open run records them; gate:31
     *                                          makes over memory, so neither (#119).
     */
    public function __construct(
        private string $root,
        private ?ProjectFiles $projectFiles = null,
        private ?ModuleFolders $moduleFolders = null,
        private bool $watched = true,
    ) {
    }

    /**
     * @return array<string, Command> The make commands, by name.
     */
    public function commands(): array
    {
        $moduleFolders = $this->moduleFolders ?? new LocalModuleFolders($this->root);
        $projectFiles = $this->projectFiles ?? new LocalProjectFiles($this->root);
        $makeParts = new MakeParts($this->root, $projectFiles, $moduleFolders, '', self::PACKAGE, $this->watched);
        $makeRun = $makeParts->makeRun();
        $themeMakes = new ThemeMakes($this->root);

        return [
            'make:component' => $themeMakes->component($makeRun),
            'make:layout' => $themeMakes->layout($makeRun),
            'make:module' => new MakeModuleCommand($makeRun, $moduleFolders),
            'make:page' => $themeMakes->page($makeRun),
            'make:policy' => new MakePolicyCommand($makeRun, $projectFiles),
            'make:theme' => $themeMakes->theme($makeRun),
            ...(new SimpleMakes())->commands($makeRun),
            ...(new WorkerMakes($projectFiles))->commands($makeRun),
            ...(new VersionedMakes())->commands($makeRun),
            ...(new IntegrationMakes($this->root, $projectFiles))->commands($makeRun),
            ...(new ScaffoldMakes($this->root, $projectFiles, $moduleFolders))->commands($makeRun),
        ];
    }
}
