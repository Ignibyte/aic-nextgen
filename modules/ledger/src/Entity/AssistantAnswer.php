<?php

declare(strict_types=1);

namespace App\Ledger\Entity;

use AIC\Component\Contracts\Component;

/**
 * What the assistant page shows (#387): its parts and the status the
 * controller answers them with.
 */
final readonly class AssistantAnswer
{
    /**
     * @param list<Component> $components The page's parts.
     * @param int             $status     200, or 422 for an unfit post.
     */
    public function __construct(
        public array $components,
        public int $status,
    ) {
    }
}
