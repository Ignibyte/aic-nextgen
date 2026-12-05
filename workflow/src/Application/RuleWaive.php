<?php

declare(strict_types=1);

namespace AIC\Workflow\Application;

use AIC\Workflow\Domain\EventType;
use AIC\Workflow\Domain\HouseRule;
use AIC\Workflow\Domain\Phase;
use AIC\Workflow\Domain\RunState;
use AIC\Workflow\Exception\WorkflowRefusal;

use function array_any;
use function json_encode;
use function trim;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

/**
 * The operator's waiver of one house rule for the open run (#409), from a terminal: the rule
 * still runs and its row still names what it found, but a break passes as waived, with the
 * reason, for this run only. A ticket whose purpose is what a rule refuses (changing gate:23's
 * steps) passes through the workflow, and the waiver is on the record as a `rule.waived` event.
 */
final readonly class RuleWaive
{
    /**
     * @param RunStore        $runStore   The open run.
     * @param EventLog        $eventLog   The run's event log.
     * @param RunHost         $runHost    Whether this is the operator's terminal.
     * @param list<HouseRule> $houseRules The house rules the project holds runs to.
     */
    public function __construct(
        private RunStore $runStore,
        private EventLog $eventLog,
        private RunHost $runHost,
        private array $houseRules,
    ) {
    }

    /**
     * @param string $ruleId The rule's id, as its `rule:<id>` row names it.
     * @param string $reason Why the run may do what the rule refuses.
     *
     * @throws WorkflowRefusal When this is not a terminal, the reason is empty, no run is open, or no house rule has the id.
     *
     * @return list<string> What was waived, and the logged event's note when it has one.
     */
    public function waive(string $ruleId, string $reason): array
    {
        $runState = $this->openRun($ruleId, $reason);
        $phase = $runState->currentPhase;
        $note = $this->eventLog->append($runState, EventType::RuleWaived, json_encode([
            'phase' => $phase instanceof Phase ? $phase->value : null,
            'reason' => $reason,
            'rule' => $ruleId,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return [
            'rule:' . $ruleId . ' is waived for run ' . $runState->runStart->runId . ': a break it finds passes as waived, '
            . 'and its row names what it found.',
            ...($note === '' ? [] : [$note]),
        ];
    }

    /**
     * @param string $ruleId The rule's id.
     * @param string $reason Why.
     *
     * @throws WorkflowRefusal When the waiver cannot be given.
     *
     * @return RunState The open run.
     */
    private function openRun(string $ruleId, string $reason): RunState
    {
        if (!$this->runHost->operatorTerminal()) {
            throw new WorkflowRefusal("workflow:waive is the operator's: run it from a terminal, not an agent's shell.");
        }

        if (trim($reason) === '') {
            throw new WorkflowRefusal('give the reason: bin/aic workflow:waive <rule> "<reason>".');
        }

        if (!array_any($this->houseRules, static fn (HouseRule $houseRule): bool => $houseRule->id === $ruleId)) {
            throw new WorkflowRefusal('no house rule is named "' . $ruleId . '": give the id its rule:<id> row names.');
        }

        $runState = $this->runStore->load();

        return $runState instanceof RunState
            ? $runState
            : throw new WorkflowRefusal('no run is open; a waiver holds for the open run only.');
    }
}
