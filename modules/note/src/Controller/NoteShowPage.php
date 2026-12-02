<?php

declare(strict_types=1);

namespace App\Note\Controller;

use AIC\Component\Domain\Heading;
use AIC\Controller\Application\PageDocuments;
use AIC\Controller\Contracts\Page;
use AIC\Controller\Contracts\PageResponse;
use AIC\Database\Contracts\QueryException;
use AIC\Entity\Application\EntityNotFoundException;
use AIC\Form\Application\FormTokens;
use AIC\Http\Application\RequestInputs;
use App\Note\Form\NoteForms;
use App\Note\Repository\NoteRepository;
use App\Note\Service\NoteRequest;
use App\Note\Service\NoteViews;
use App\Theme\Components\NoteCard\NoteCard;
use JsonException;
use LogicException;
use Override;
use Psr\Http\Message\ServerRequestInterface;

/**
 * GET /notes/{id}: the note, the form that edits it and the button that
 * deletes it; 404 when there is no such note.
 */
final readonly class NoteShowPage implements Page
{
    /**
     * @param NoteRepository $noteRepository The notes.
     * @param NoteRequest    $noteRequest    Reads the note's id.
     * @param NoteViews      $noteViews      The note pages' documents.
     * @param NoteForms      $noteForms      The note forms.
     * @param FormTokens     $formTokens     The visitor's CSRF token, for the form.
     * @param PageDocuments  $pageDocuments  The document around the page.
     * @param RequestInputs  $requestInputs  Reads the request's values.
     */
    public function __construct(
        private NoteRepository $noteRepository,
        private NoteRequest $noteRequest,
        private NoteViews $noteViews,
        private NoteForms $noteForms,
        private FormTokens $formTokens,
        private PageDocuments $pageDocuments,
        private RequestInputs $requestInputs,
    ) {
    }

    /**
     * @param ServerRequestInterface $serverRequest The request, with the `id` attribute.
     *
     * @throws QueryException When the note cannot be read.
     * @throws JsonException  When a value cannot be encoded as JSON.
     * @throws LogicException When the required application state is unavailable.
     *
     * @return PageResponse The note, or the 404 page.
     */
    #[Override]
    public function page(ServerRequestInterface $serverRequest): PageResponse
    {
        try {
            $note = $this->noteRepository->find($this->noteRequest->noteId($this->requestInputs->read($serverRequest)));
        } catch (EntityNotFoundException) {
            return $this->pageDocuments->page($this->noteViews->notFound(), 404, 'Notes');
        }

        $path = '/notes/' . $note->id;

        $content = [
            new NoteCard($note->title, $note->body, $note->createdAt),
            new Heading('Edit'),
            $this->noteForms->form($this->formTokens->guard($serverRequest), $path, $note->title, $note->body, ''),
            $this->noteForms->deleteForm($this->formTokens->guard($serverRequest), $path),
        ];

        return $this->pageDocuments->page($this->noteViews->page($content), 200, 'Notes');
    }
}
