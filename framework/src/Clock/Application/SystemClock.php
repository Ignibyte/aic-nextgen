<?php

declare(strict_types=1);

namespace AIC\Clock\Application;

use DateTimeImmutable;
use Override;
use Psr\Clock\ClockInterface;

/**
 * The system's clock behind the PSR-20 seam (#355): the time a request or a
 * command reads, in the default time zone. The build wires it wherever a
 * module asks for a `ClockInterface` and binds none of its own.
 */
final readonly class SystemClock implements ClockInterface
{
    /**
     * @return DateTimeImmutable The time now, in the default time zone.
     */
    #[Override]
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now');
    }
}
