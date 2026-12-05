<?php

declare(strict_types=1);

namespace AIC\Component\Domain;

use AIC\Component\Contracts\Component;

/**
 * One cell of a `TableRow` (#230): text, a link when it has an address, or
 * components (#416), such as a toned `Badge`, which take the text's place.
 */
final readonly class TableCell
{
    /**
     * @param string          $text   What it shows.
     * @param string          $href   Where it links; empty for plain text.
     * @param string          $target The link's Tessera target (`@name`); empty for a whole visit.
     * @param list<Component> $parts  What it shows in place of the text and link; empty for none.
     */
    public function __construct(
        public string $text,
        public string $href = '',
        public string $target = '',
        public array $parts = [],
    ) {
    }
}
