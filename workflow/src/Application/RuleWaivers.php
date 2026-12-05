<?php

declare(strict_types=1);

namespace AIC\Workflow\Application;

use AIC\Workflow\Exception\WorkflowRefusal;

/**
 * The house rules the operator waived for a run (#409), read from its `rule.waived` events.
 */
interface RuleWaivers
{
    /**
     * @param string $runId  A run.
     * @param string $ruleId A house rule's id.
     *
     * @throws WorkflowRefusal When the event log is there and cannot be read.
     *
     * @return string|null Why the operator waived the rule for the run, the last reason given; null when they did not.
     */
    public function reason(string $runId, string $ruleId): ?string;
}
