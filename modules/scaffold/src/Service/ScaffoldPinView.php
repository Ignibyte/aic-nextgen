<?php

declare(strict_types=1);

namespace App\Scaffold\Service;

use AIC\Component\Contracts\Component;
use AIC\Component\Contracts\Region;
use AIC\Component\Contracts\Regions;
use AIC\Component\Domain\Alert;
use AIC\Component\Domain\AlertSeverity;
use AIC\Component\Domain\Button;
use AIC\Component\Domain\Form;
use AIC\Component\Domain\FormField;
use AIC\Component\Domain\GuardFields;
use AIC\Component\Domain\Input;
use InvalidArgumentException;

/**
 * The content region of the page at /scaffold, made by bin/aic make:page-action
 * (#322): the form that posts to /scaffold/scaffold-pin. Place `components()` in that page's
 * content region; Tessera submits a form to the region it sits in, so the
 * action's answer replaces it in place. The controller wraps the regions in
 * its document (#387).
 */
final readonly class ScaffoldPinView
{
    /**
     * @param GuardFields $guardFields The form's CSRF token and honeypot.
     * @param string      $value       The value to show again; empty for none.
     * @param string      $reason      Why the action refused; empty for none.
     *
     * @return list<Component> The form, its field marked and the reason above it when there is one.
     */
    public function components(GuardFields $guardFields, string $value, string $reason): array
    {
        $formField = new FormField('Value', 'scaffold-pin-value', new Input('scaffold-pin-value', 'value', $value, $reason !== ''));
        $button = new Button('Scaffold Pin', 'submit', 'scaffold-pin-go');
        $fields = $reason === ''
            ? [$formField, $button]
            : [new Alert(AlertSeverity::Error, $reason, 'scaffold-pin-reason'), $formField, $button];

        return [new Form('scaffold-pin', '/scaffold/scaffold-pin', $fields, $guardFields)];
    }

    /**
     * @param GuardFields $guardFields The form's CSRF token and honeypot.
     * @param string      $value       The posted value, shown again with a reason.
     * @param string      $reason      Why the action refused; empty when it was done.
     *
     * @throws InvalidArgumentException When the region's name is invalid.
     *
     * @return Regions The content region.
     */
    public function regions(GuardFields $guardFields, string $value, string $reason): Regions
    {
        return new Regions([new Region('content', $this->components($guardFields, $value, $reason))]);
    }
}
