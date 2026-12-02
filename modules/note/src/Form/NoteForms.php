<?php

declare(strict_types=1);

namespace App\Note\Form;

use AIC\Component\Domain\Alert;
use AIC\Component\Domain\AlertSeverity;
use AIC\Component\Domain\Button;
use AIC\Component\Domain\Form;
use AIC\Component\Domain\FormField;
use AIC\Component\Domain\GuardFields;
use AIC\Component\Domain\Input;
use AIC\Component\Domain\Textarea;
use JsonException;
use LogicException;

/**
 * The note forms, built from the atoms: the one that creates or edits a
 * note, and the one whose button deletes it. Each carries the visitor's CSRF
 * token (#42) and an envelope naming its note (#43).
 */
final readonly class NoteForms
{
    /**
     * @param NoteEnvelope $noteEnvelope Binds each form to its note.
     */
    public function __construct(
        private NoteEnvelope $noteEnvelope,
    ) {
    }

    /**
     * @param GuardFields $guardFields The request, with its session.
     * @param string      $action      Where it posts.
     * @param string      $title       The title to show in the field.
     * @param string      $body        The body to show in the field.
     * @param string      $error       The error to show; empty for none.
     *
     * @throws JsonException  When a value cannot be encoded as JSON.
     * @throws LogicException When the required application state is unavailable.
     *
     * @return Form The form.
     */
    public function form(
        GuardFields $guardFields,
        string $action,
        string $title,
        string $body,
        string $error,
    ): Form {
        $alerts = $error === ''
            ? []
            : [new Alert(AlertSeverity::Error, $error, 'form-error')];
        $fields = [
            $this->noteEnvelope->field($action),
            ...$alerts,
            new FormField('Title', 'title', new Input('title', 'title', $title, $error !== '')),
            new FormField('Body', 'body', new Textarea('body', 'body', $body)),
            new Button('Save', 'submit', ''),
        ];

        return new Form('note-form', $action, $fields, $guardFields);
    }

    /**
     * @param GuardFields $guardFields The posted form, with its session.
     * @param string      $action      Where it posts.
     * @param PostedNote  $postedNote  What was posted, with its error.
     *
     * @throws JsonException  When the envelope cannot be encoded.
     * @throws LogicException When the required application state is unavailable.
     *
     * @return Form The form again, holding what was posted and showing the error.
     */
    public function again(GuardFields $guardFields, string $action, PostedNote $postedNote): Form
    {
        return $this->form($guardFields, $action, $postedNote->title, $postedNote->body, $postedNote->error);
    }

    /**
     * @param GuardFields $guardFields The request, with its session.
     * @param string      $path        The note's path.
     *
     * @throws JsonException  When a value cannot be encoded as JSON.
     * @throws LogicException When the required application state is unavailable.
     *
     * @return Form The form whose button deletes the note.
     */
    public function deleteForm(GuardFields $guardFields, string $path): Form
    {
        $fields = [$this->noteEnvelope->field($path), new Button('Delete', 'submit', 'delete')];

        return new Form('', $path . '/delete', $fields, $guardFields);
    }
}
