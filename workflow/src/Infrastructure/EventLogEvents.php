<?php

declare(strict_types=1);

namespace AIC\Workflow\Infrastructure;

use AIC\Workflow\Exception\WorkflowRefusal;
use RuntimeException;
use SplFileObject;
use stdClass;

use function is_file;
use function json_decode;
use function rtrim;

/**
 * The run's event log read back (#407, #409): every event in `events.jsonl` that names its type,
 * run and ticket, for the readers that judge from it (the made ledger's carried rows, the
 * operator's waivers). The engine alone writes the log and the guard walls it.
 */
final readonly class EventLogEvents
{
    /**
     * @param string $root The project's root.
     */
    public function __construct(
        private string $root,
    ) {
    }

    /**
     * @throws WorkflowRefusal When the log is there and cannot be opened.
     *
     * @return list<JsonReader> Each event, oldest first; a line that is no event is passed over.
     */
    public function all(): array
    {
        $splFileObject = $this->opened();
        $events = [];

        while ($splFileObject instanceof SplFileObject && !$splFileObject->eof()) {
            $events = [...$events, ...self::event($splFileObject->fgets())];
        }

        return $events;
    }

    /**
     * @throws WorkflowRefusal When the log is there and cannot be opened.
     *
     * @return SplFileObject|null The log, open to read; null when there is none yet.
     */
    private function opened(): ?SplFileObject
    {
        $path = $this->root . '/' . RunStateFile::DIRECTORY . '/events.jsonl';

        try {
            return is_file($path)
                ? new SplFileObject($path, 'r')
                : null;
        } catch (RuntimeException $runtimeException) {
            throw new WorkflowRefusal('the event log could not be read: ' . $runtimeException->getMessage(), 0, $runtimeException);
        }
    }

    /**
     * @param string $line One line of the log.
     *
     * @return list<JsonReader> The event it holds; none when it holds no event that names its type, run and ticket.
     */
    private static function event(string $line): array
    {
        $decoded = [json_decode(rtrim($line, "\n"))];

        if (!$decoded[0] instanceof stdClass) {
            return [];
        }

        $jsonReader = new JsonReader($decoded[0], 'events.jsonl');

        try {
            return $jsonReader->string('type') !== '' && $jsonReader->string('run_id') !== '' && $jsonReader->string('ticket_id') !== ''
                ? [$jsonReader]
                : [];
        } catch (WorkflowRefusal) {
            return [];
        }
    }
}
