<?php

declare(strict_types=1);

namespace AIC\Workflow\Infrastructure;

use AIC\Workflow\Application\RuleWaivers;
use AIC\Workflow\Exception\WorkflowRefusal;
use Override;

/**
 * The waivers in the run's event log (#409): the engine alone writes it and the guard walls it,
 * so a `rule.waived` event there is the operator's.
 */
final readonly class RuleWaiversFile implements RuleWaivers
{
    /**
     * @param EventLogEvents $eventLogEvents The event log, read back.
     */
    public function __construct(
        private EventLogEvents $eventLogEvents,
    ) {
    }

    /**
     * @param string $runId  A run.
     * @param string $ruleId A house rule's id.
     *
     * @throws WorkflowRefusal When the event log is there and cannot be read.
     *
     * @return string|null The last reason the operator gave to waive the rule for the run; null when they did not.
     */
    #[Override]
    public function reason(string $runId, string $ruleId): ?string
    {
        $reason = null;

        foreach ($this->eventLogEvents->all() as $jsonReader) {
            $reason = $jsonReader->string('type') === 'rule.waived' && $jsonReader->string('run_id') === $runId
                ? self::waived($jsonReader, $ruleId) ?? $reason
                : $reason;
        }

        return $reason;
    }

    /**
     * @param JsonReader $jsonReader A `rule.waived` event.
     * @param string     $ruleId     The rule.
     *
     * @return string|null The reason, when it waives the rule; null for another rule or a bad payload.
     */
    private static function waived(JsonReader $jsonReader, string $ruleId): ?string
    {
        try {
            $payload = $jsonReader->object('payload');

            return $payload->string('rule') === $ruleId
                ? $payload->string('reason')
                : null;
        } catch (WorkflowRefusal) {
            return null;
        }
    }
}
