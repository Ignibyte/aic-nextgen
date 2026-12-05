<?php

declare(strict_types=1);

namespace AIC\Workflow\Infrastructure;

use AIC\Workflow\Application\RuleWaivers;
use AIC\Workflow\Exception\WorkflowRefusal;
use Override;
use RuntimeException;
use SplFileObject;
use stdClass;

use function is_file;
use function json_decode;
use function rtrim;

/**
 * The waivers in the run's event log (#409): the engine alone writes it and the guard walls it,
 * so a `rule.waived` event there is the operator's.
 */
final readonly class RuleWaiversFile implements RuleWaivers
{
    /**
     * @param string $root The project's root.
     */
    public function __construct(
        private string $root,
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
        $path = $this->root . '/' . RunStateFile::DIRECTORY . '/events.jsonl';

        try {
            $splFileObject = is_file($path)
                ? new SplFileObject($path, 'r')
                : null;
        } catch (RuntimeException $runtimeException) {
            throw new WorkflowRefusal('the event log could not be read: ' . $runtimeException->getMessage(), 0, $runtimeException);
        }

        $reason = null;

        while ($splFileObject instanceof SplFileObject && !$splFileObject->eof()) {
            $reason = self::waived(rtrim($splFileObject->fgets(), "\n"), $runId, $ruleId) ?? $reason;
        }

        return $reason;
    }

    /**
     * @param string $line   One line of the log.
     * @param string $runId  The run.
     * @param string $ruleId The rule.
     *
     * @return string|null The reason, when the line waives the rule for the run.
     */
    private static function waived(string $line, string $runId, string $ruleId): ?string
    {
        $event = [json_decode($line)];

        try {
            $jsonReader = $event[0] instanceof stdClass
                ? new JsonReader($event[0], 'events.jsonl')
                : null;

            return $jsonReader instanceof JsonReader
                && $jsonReader->string('type') === 'rule.waived'
                && $jsonReader->string('run_id') === $runId
                && $jsonReader->object('payload')->string('rule') === $ruleId
                ? $jsonReader->object('payload')->string('reason')
                : null;
        } catch (WorkflowRefusal) {
            return null;
        }
    }
}
