<?php

declare(strict_types=1);

namespace AIC\Entity\Application;

use AIC\Database\Contracts\Row;

/**
 * A row a request reads once (#393): the one mutable holder a readonly
 * Repository may keep. AIC runs every request in fresh PHP state, so the
 * holder lives no longer than the request and needs no clearing. It is shared
 * by sharing its owner: a plugin, which a provider builds once per request,
 * holds one through a constructor default (`= new RequestRow()`) and serves
 * every caller, so a layout and a page that ask it read the row once. A row
 * written later in the request is the caller's to read again.
 *
 * ```php
 * return $this->requestRow->held()
 *     ? $this->requestRow->row()
 *     : $this->requestRow->hold($this->read($entityStore));
 * ```
 */
final class RequestRow
{
    /**
     * Whether a row, or its absence, is held.
     */
    private bool $held = false;

    /**
     * The row held; null before the first read, or when the read found none.
     */
    private ?Row $row = null;

    /**
     * @return bool Whether this request read it already.
     */
    public function held(): bool
    {
        return $this->held;
    }

    /**
     * @return Row|null The row held; null when none is held, or the read found none.
     */
    public function row(): ?Row
    {
        return $this->row;
    }

    /**
     * @param Row|null $row What the request's read found.
     *
     * @return Row|null It, held for the rest of the request.
     */
    public function hold(?Row $row): ?Row
    {
        $this->row = $row;
        $this->held = true;

        return $row;
    }
}
