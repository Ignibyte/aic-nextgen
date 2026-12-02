<?php

declare(strict_types=1);

namespace App\Note\Controller;

use AIC\Controller\Application\PageDocuments;
use AIC\Controller\Contracts\Page;
use AIC\Controller\Contracts\PageResponse;
use AIC\Controller\Domain\PageRedirect;
use AIC\Database\Contracts\QueryException;
use AIC\Entity\Application\EntityNotFoundException;
use AIC\Form\Application\FormTokens;
use AIC\Http\Application\RequestInputs;
use App\Note\Form\NoteEnvelope;
use App\Note\Form\NoteForms;
use App\Note\Repository\NoteRepository;
use App\Note\Service\NoteRequest;
use App\Note\Service\NoteViews;
use JsonException;
use LogicException;
use Override;
use Psr\Http\Message\ServerRequestInterface;

/**
 * POST /notes/{id}: a valid title saves the note and answers 303 to its page;
 * an invalid one shows the form again, with its error, as 422; 404 when there
 * is no such note.
 */
final readonly class NoteUpdatePost implements Page
{
    /**
     * @param NoteRepository $noteRepository The notes.
     * @param NoteRequest    $noteRequest    Reads the note's id and the posted note.
     * @param NoteViews      $noteViews      The note pages' documents.
     * @param NoteForms      $noteForms      The note forms.
     * @param NoteEnvelope   $noteEnvelope   Checks the form was issued for this note.
     * @param FormTokens     $formTokens     The visitor's CSRF token, for the form.
     * @param PageDocuments  $pageDocuments  The document around the page.
     * @param RequestInputs  $requestInputs  Reads the request's values.
     */
    public function __construct(
        private NoteRepository $noteRepository,
        private NoteRequest $noteRequest,
        private NoteViews $noteViews,
        private NoteForms $noteForms,
        private NoteEnvelope $noteEnvelope,
        private FormTokens $formTokens,
        private PageDocuments $pageDocuments,
        private RequestInputs $requestInputs,
    ) {
    }

    /**
     * @param ServerRequestInterface $serverRequest The posted form, with the `id` attribute.
     *
     * @throws QueryException When the note cannot be stored.
     * @throws JsonException  When a value cannot be encoded as JSON.
     * @throws LogicException When the required application state is unavailable.
     *
     * @return PageResponse The redirect, the form again as 422, the 404 page, or 400 for an altered form.
     */
    #[Override]
    public function page(ServerRequestInterface $serverRequest): PageResponse
    {
        $inputValues = $this->requestInputs->read($serverRequest);
        $noteId = $this->noteRequest->noteId($inputValues);
        $path = '/notes/' . $noteId;
        $postedNote = $this->noteRequest->posted($inputValues);

        if (!$this->noteEnvelope->matches($inputValues, $path)) {
            return $this->pageDocuments->page($this->noteViews->altered(), 400, 'Notes');
        }

        if ($postedNote->error !== '') {
            $form = $this->noteForms->again($this->formTokens->guard($serverRequest), $path, $postedNote);

            return $this->pageDocuments->page($this->noteViews->edit($form), 422, 'Notes');
        }

        try {
            $this->noteRepository->update($noteId, $postedNote->title, $postedNote->body);
        } catch (EntityNotFoundException) {
            return $this->pageDocuments->page($this->noteViews->notFound(), 404, 'Notes');
        }

        return new PageRedirect($path);
    }
}
