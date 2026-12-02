<?php

declare(strict_types=1);

namespace App\Site\Form;

use AIC\Component\Domain\Alert;
use AIC\Component\Domain\AlertSeverity;
use AIC\Component\Domain\Button;
use AIC\Component\Domain\Form;
use AIC\Component\Domain\FormField;
use AIC\Component\Domain\GuardFields;
use AIC\Component\Domain\Input;
use App\Theme\Components\GreetingStatus\GreetingStatus;

/**
 * The form that posts a name to /hello, shown on the home page and again,
 * with its error, when a post is refused; built from the catalog atoms.
 */
final readonly class GreetingForm
{
    /**
     * @param GuardFields $guardFields The visitor's CSRF token and the honeypot.
     * @param string      $value       The name to show in the field.
     * @param string      $error       The error to show; empty for none.
     *
     * @return Form The form.
     */
    public function form(GuardFields $guardFields, string $value, string $error): Form
    {
        $alerts = $error === ''
            ? []
            : [new Alert(AlertSeverity::Error, $error, 'form-error')];
        $fields = [
            ...$alerts,
            new FormField('Name', 'name', new Input('name', 'name', $value)),
            new Button('Greet', 'submit', ''),
            new GreetingStatus(),
        ];

        return new Form('greeting-form', '/hello', $fields, $guardFields);
    }
}
