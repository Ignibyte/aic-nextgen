<?php

declare(strict_types=1);

namespace App\Note\Controller;

use AIC\Component\Domain\Heading;
use AIC\Controller\Application\PageDocuments;
use AIC\Controller\Contracts\Page;
use AIC\Controller\Contracts\PageResponse;
use AIC\Controller\Domain\PageRedirect;
use AIC\Database\Contracts\QueryException;
use AIC\Form\Application\FormTokens;
use AIC\Http\Application\RequestInputs;
use App\Note\Form\NoteForms;
use App\Note\Repository\NoteRepository;
use App\Note\Service\NoteRequest;
use App\Note\Service\NoteViews;
use JsonException;
use LogicException;
use Override;
use Psr\Http\Message\ServerRequestInterface;

/**
 * POST /notes: a valid title creates the note and answers 303 to its page; an
 * invalid one shows the form again, with its error, as 422.
 */
final readonly class NoteCreatePost implements Page
{
    /**
     * @param NoteRepository $noteRepository The notes.
     * @param NoteRequest    $noteRequest    Reads the posted note.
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
     * @param ServerRequestInterface $serverRequest The posted form.
     *
     * @throws QueryException When the note cannot be stored.
     * @throws JsonException  When a value cannot be encoded as JSON.
     * @throws LogicException When the required application state is unavailable.
     *
     * @return PageResponse The redirect, or the form again as 422.
     */
    #[Override]
    public function page(ServerRequestInterface $serverRequest): PageResponse
    {
        $postedNote = $this->noteRequest->posted($this->requestInputs->read($serverRequest));

        if ($postedNote->error !== '') {
            $form = $this->noteForms->again($this->formTokens->guard($serverRequest), '/notes', $postedNote);

            return $this->pageDocuments->page($this->noteViews->page([new Heading('New note'), $form]), 422, 'Notes');
        }

        return new PageRedirect('/notes/' . $this->noteRepository->create($postedNote->title, $postedNote->body));
    }
}
