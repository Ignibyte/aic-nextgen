<?php

declare(strict_types=1);

namespace App\Note\Controller;

use AIC\Component\Domain\Heading;
use AIC\Controller\Application\PageDocuments;
use AIC\Controller\Contracts\Page;
use AIC\Controller\Contracts\PageResponse;
use AIC\Database\Contracts\QueryException;
use AIC\Form\Application\FormTokens;
use App\Note\Form\NoteForms;
use App\Note\Repository\NoteRepository;
use App\Note\Service\NoteViews;
use JsonException;
use LogicException;
use Override;
use Psr\Http\Message\ServerRequestInterface;

/**
 * GET /notes: every note, oldest first, each linking to its page, and the form
 * that creates one.
 */
final readonly class NoteListPage implements Page
{
    /**
     * @param NoteRepository $noteRepository The notes.
     * @param NoteViews      $noteViews      The note pages' documents.
     * @param NoteForms      $noteForms      The note forms.
     * @param FormTokens     $formTokens     The visitor's CSRF token, for the form.
     * @param PageDocuments  $pageDocuments  The document around the page.
     */
    public function __construct(
        private NoteRepository $noteRepository,
        private NoteViews $noteViews,
        private NoteForms $noteForms,
        private FormTokens $formTokens,
        private PageDocuments $pageDocuments,
    ) {
    }

    /**
     * @param ServerRequestInterface $serverRequest The request.
     *
     * @throws QueryException When the notes cannot be read.
     * @throws JsonException  When a value cannot be encoded as JSON.
     * @throws LogicException When the required application state is unavailable.
     *
     * @return PageResponse The list.
     */
    #[Override]
    public function page(ServerRequestInterface $serverRequest): PageResponse
    {
        $content = [
            $this->noteViews->noteList($this->noteRepository->all()),
            new Heading('New note'),
            $this->noteForms->form($this->formTokens->guard($serverRequest), $serverRequest->getUri()->getPath(), '', '', ''),
        ];

        return $this->pageDocuments->page($this->noteViews->page($content), 200, 'Notes');
    }
}
