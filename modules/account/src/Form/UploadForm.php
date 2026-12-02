<?php

declare(strict_types=1);

namespace App\Account\Form;

use AIC\Component\Domain\Alert;
use AIC\Component\Domain\AlertSeverity;
use AIC\Component\Domain\Button;
use AIC\Component\Domain\FileInput;
use AIC\Component\Domain\Form;
use AIC\Component\Domain\FormEncoding;
use AIC\Component\Domain\FormField;
use AIC\Component\Domain\GuardFields;
use LogicException;

/**
 * The form that uploads one file to /uploads (#44), with the reason when the
 * last one was refused.
 */
final readonly class UploadForm
{
    /**
     * @param GuardFields $guardFields The request, with its session.
     * @param string      $error       Why the last upload was refused; empty for none.
     *
     * @throws LogicException When the required application state is unavailable.
     *
     * @return Form The form.
     */
    public function form(GuardFields $guardFields, string $error): Form
    {
        $accept = 'image/png,image/jpeg,image/gif,application/pdf,text/plain';
        $alerts = $error === ''
            ? []
            : [new Alert(AlertSeverity::Error, $error, 'upload-error')];
        $fields = [...$alerts, new FormField('File', 'file', new FileInput('file', 'file', $accept)), new Button('Upload', 'submit', '')];

        return new Form('upload-form', '/uploads', $fields, $guardFields, FormEncoding::Multipart);
    }
}
