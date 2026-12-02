<?php

declare(strict_types=1);

namespace App\Ledger\Entity;

/**
 * What one step of GET /ledger/guards read before its writes were rolled back (#310, #388): the lines it keeps.
 */
final readonly class LedgerNotes
{
    /**
     * @param list<string> $lines Each thing read and what it was, in order; empty for a step that only writes.
     */
    public function __construct(
        public array $lines = [],
    ) {
    }
}
