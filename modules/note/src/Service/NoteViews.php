<?php

declare(strict_types=1);

namespace App\Note\Service;

use AIC\Component\Contracts\Component;
use AIC\Component\Contracts\Region;
use AIC\Component\Contracts\Regions;
use AIC\Component\Domain\Badge;
use AIC\Component\Domain\Form;
use AIC\Component\Domain\Heading;
use AIC\Component\Domain\KeyedComponent;
use AIC\Component\Domain\Link;
use AIC\Component\Domain\Paragraph;
use App\Note\Entity\Note;
use App\Theme\Components\NoteList\NoteList;
use InvalidArgumentException;

use function count;

/**
 * The note pages' regions: their content and the All notes link on
 * AppLayout, the 400, 403 and 404 among them, and the list of notes; each
 * controller wraps them in its document and status (#387). The forms are
 * NoteForms'.
 */
final readonly class NoteViews
{
    /**
     * @param list<Component> $content The `content` region's components.
     *
     * @throws InvalidArgumentException When a region's name is invalid.
     *
     * @return Regions The page's regions: its content, and the All notes link in `nav`; the controller titles it Notes.
     */
    public function page(array $content): Regions
    {
        return new Regions([new Region('content', $content), new Region('nav', [new Link('All notes', '/notes')])]);
    }

    /**
     * @param Form $form The note's form, shown again with its error.
     *
     * @throws InvalidArgumentException When a region's name is invalid.
     *
     * @return Regions The edit page's regions: its heading and the form.
     */
    public function edit(Form $form): Regions
    {
        return $this->page([new Heading('Edit'), $form]);
    }

    /**
     * @param list<Note> $notes The notes, in order.
     *
     * @return NoteList Their count as a badge and a link to each note's page, keyed by its id.
     */
    public function noteList(array $notes): NoteList
    {
        $links = [];

        foreach ($notes as $note) {
            $links[] = new KeyedComponent((string) $note->id, new Link($note->title, '/notes/' . $note->id));
        }

        return new NoteList(new Badge((string) count($notes), 'note-count'), $links);
    }

    /**
     * @throws InvalidArgumentException When a region's name is invalid.
     *
     * @return Regions The 400 page's regions for a note form whose envelope was altered or names another note.
     */
    public function altered(): Regions
    {
        return $this->page([new Paragraph('This form was changed after it was sent. Reload the note and try again.', 'altered')]);
    }

    /**
     * @throws InvalidArgumentException When a region's name is invalid.
     *
     * @return Regions The 404 page's regions for a note that does not exist.
     */
    public function notFound(): Regions
    {
        return $this->page([new Paragraph('Note not found.', 'not-found')]);
    }

    /**
     * @throws InvalidArgumentException When a region's name is invalid.
     *
     * @return Regions The 403 page's regions for a pinned note the actor may not delete (#304).
     */
    public function forbidden(): Regions
    {
        return $this->page([new Paragraph('This note is pinned: deleting it needs notes.delete-pinned.', 'forbidden')]);
    }
}
