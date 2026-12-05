<?php

declare(strict_types=1);

namespace AIC\Workflow\Application;

use AIC\Workflow\Exception\WorkflowRefusal;

/**
 * What `workflow:waive` reaches the run through (#409), apart from `WorkflowContext` so the kernel
 * that implements that stays under PHPMD's coupling cap, as `AmendContext` is.
 */
interface WaiveContext
{
    /**
     * @throws WorkflowRefusal When the workflow is not installed in this project.
     *
     * @return RuleWaive The operator's waiver of a house rule for the open run.
     */
    public function ruleWaive(): RuleWaive;
}
