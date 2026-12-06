<?php

declare(strict_types=1);

namespace AIC\Workflow\Infrastructure;

use AIC\Workflow\Application\HouseRuleCheck;
use AIC\Workflow\Application\RuleFiles;
use AIC\Workflow\Application\RuleRunner;
use AIC\Workflow\Domain\HouseRule;
use AIC\Workflow\Domain\Phase;

/**
 * Builds one `rule:<id>` check (#104) with what it reads: the run's changes as files, the
 * runner, the record and the operator's waivers (#409). Apart from `RuleParts`, so that stays
 * under PHPMD's coupling cap.
 */
final readonly class HouseRuleChecks
{
    /**
     * @param string        $root          The project's root.
     * @param EvidenceParts $evidenceParts The store, the subject and the host.
     * @param RuleFiles     $ruleFiles     The rule files as they are now.
     * @param RuleRunner    $ruleRunner    Runs a rule and reads its verdict.
     */
    public function __construct(
        private string $root,
        private EvidenceParts $evidenceParts,
        private RuleFiles $ruleFiles,
        private RuleRunner $ruleRunner,
    ) {
    }

    /**
     * @param Phase     $phase     Code, check or complete.
     * @param HouseRule $houseRule The rule.
     *
     * @return HouseRuleCheck Its check at the phase.
     */
    public function check(Phase $phase, HouseRule $houseRule): HouseRuleCheck
    {
        $parts = $this->evidenceParts;

        return new HouseRuleCheck(
            $phase,
            $houseRule,
            $this->ruleFiles,
            new RuleInputs($this->root, $parts->runHost(), $parts->runSubject()),
            $this->ruleRunner,
            $parts->evidenceRecorder(),
            $parts->runSubject(),
            new RuleWaiversFile(new EventLogEvents($this->root)),
        );
    }
}
