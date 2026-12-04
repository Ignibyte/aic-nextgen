<?php

declare(strict_types=1);

namespace App\Ledger\Service;

use JsonSerializable;
use Override;

/**
 * The body of LedgerOnceApi, made by bin/aic make:api (#122): whether the
 * ledger has an entry, and whether the plugin answered one row both times
 * (#393).
 */
final readonly class LedgerOnceBody implements JsonSerializable
{
    /**
     * @param bool $found Whether the ledger has an entry.
     * @param bool $same  Whether both asks answered the one row the request read.
     */
    public function __construct(
        private bool $found,
        private bool $same,
    ) {
    }

    /**
     * @return array<string, bool> The JSON object.
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return ['found' => $this->found, 'same' => $this->same];
    }
}
