<?php

declare(strict_types=1);

namespace AIC\Workflow\Infrastructure;

use AIC\Workflow\Application\RuleWaive;
use AIC\Workflow\Application\WaiveContext;
use AIC\Workflow\Exception\WorkflowRefusal;
use Override;

/**
 * `workflow:waive`'s parts (#409), built at the command from the project's `config/workflow.php`,
 * as `AmendParts` builds `workflow:amend`'s.
 */
final readonly class WaiveParts implements WaiveContext
{
    /**
     * @param string       $root         The project's root.
     * @param SettingsFile $settingsFile Reads `config/workflow.php`.
     */
    public function __construct(
        private string $root,
        private SettingsFile $settingsFile = new SettingsFile(),
    ) {
    }

    /**
     * @throws WorkflowRefusal When the workflow is not installed in this project.
     *
     * @return RuleWaive The operator's waiver.
     */
    #[Override]
    public function ruleWaive(): RuleWaive
    {
        $workflowSettings = $this->settingsFile->read($this->root);

        return (new WorkflowParts($this->root, $workflowSettings))->holdParts()->ruleWaive($workflowSettings->houseRules);
    }
}
