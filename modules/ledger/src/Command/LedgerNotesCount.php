<?php

declare(strict_types=1);

namespace App\Ledger\Command;

use AIC\Controller\Contracts\Command;
use AIC\Controller\Contracts\CommandInput;
use AIC\Controller\Contracts\CommandResponse;
use AIC\Controller\Domain\CommandResult;
use AIC\Database\Contracts\QueryException;
use App\Note\Repository\NoteRepository;
use InvalidArgumentException;
use Override;

use function count;

/**
 * `aic ledger:notes-count`, made by bin/aic make:command (#122): how many
 * notes there are, read through the note module's exported repository, which
 * the build makes once in `NoteExports` for both modules (#392).
 */
final readonly class LedgerNotesCount implements Command
{
    /**
     * @param NoteRepository $noteRepository The notes, exported by the note module.
     */
    public function __construct(
        private NoteRepository $noteRepository,
    ) {
    }

    /**
     * @param CommandInput $commandInput The arguments.
     *
     * @throws QueryException           When the notes cannot be read.
     * @throws InvalidArgumentException When a read value or the command result is invalid.
     *
     * @return CommandResponse The count on one line, exit 0.
     */
    #[Override]
    public function command(CommandInput $commandInput): CommandResponse
    {
        return new CommandResult([count($this->noteRepository->all()) . ' notes'], 0);
    }
}
