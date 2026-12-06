<?php

declare(strict_types=1);

namespace AIC\Workflow\Application;

use AIC\Controller\Contracts\Command;
use AIC\Controller\Contracts\CommandInput;
use AIC\Controller\Contracts\CommandResponse;
use AIC\Controller\Domain\CommandResult;
use AIC\Workflow\Exception\WorkflowRefusal;
use InvalidArgumentException;
use Override;

/**
 * `bin/aic workflow:waive <rule> "<reason>"` (#409): the operator waives one house rule for the
 * open run, from a terminal. The guard walls it in the agent's shell.
 */
final readonly class WorkflowWaiveCommand implements Command
{
    /**
     * @param WaiveContext $waiveContext The waiver's parts.
     */
    public function __construct(
        private WaiveContext $waiveContext,
    ) {
    }

    /**
     * @param CommandInput $commandInput The rule's id, then the reason (the words after it).
     *
     * @throws InvalidArgumentException When a called boundary reports its documented failure.
     *
     * @return CommandResponse 0 with what was waived; 2 with why it was refused.
     */
    #[Override]
    public function command(CommandInput $commandInput): CommandResponse
    {
        try {
            $lines = $this->waiveContext->ruleWaive()->waive(
                $commandInput->argument(0, ''),
                (new CommandWords())->from($commandInput, 1),
            );

            return new CommandResult($lines, 0);
        } catch (WorkflowRefusal $workflowRefusal) {
            return new CommandResult(['workflow:waive — ' . $workflowRefusal->getMessage()], 2);
        }
    }
}
