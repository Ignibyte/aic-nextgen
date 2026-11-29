<?php

declare(strict_types=1);

namespace Gates\Application;

use AIC\Clock\Application\SystemClock;
use Psr\Clock\ClockInterface;

/**
 * The framework's own answer to an interface a module's constructor may ask
 * for (#355). The build seeds every module's wiring scope with these, and a
 * module's `->binding()` of the same interface replaces one.
 */
final readonly class FrameworkBindings
{
    public const array DEFAULTS = [
        ClockInterface::class => SystemClock::class,
    ];
}
