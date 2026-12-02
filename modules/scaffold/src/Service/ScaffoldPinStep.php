<?php

declare(strict_types=1);

namespace App\Scaffold\Service;

use AIC\Http\Domain\InputValues;

use function trim;

/**
 * What POST /scaffold/scaffold-pin does, made by bin/aic make:page-action (#322): one call,
 * which answers why it refused or nothing. The made one refuses a blank
 * `value`; put the action's own call in its place. It takes the request's
 * values, never the request (#387).
 */
final readonly class ScaffoldPinStep
{
    /**
     * @param InputValues $inputValues The posted form's values.
     *
     * @return string Why it was refused, a sentence; empty when it was done.
     */
    public function run(InputValues $inputValues): string
    {
        return trim($inputValues->posted('value')) === ''
            ? 'A value is required.'
            : '';
    }
}
