<?php

declare(strict_types=1);

namespace App\Note\Service;

use AIC\Http\Domain\InputValues;
use App\Note\Form\PostedNote;

use function ctype_digit;
use function preg_match;
use function trim;

/**
 * What the note pages read from a request: the note's id from the route, and
 * the posted note, its title checked.
 */
final readonly class NoteRequest
{
    /**
     * @param InputValues $inputValues A request's values on `/notes/{id:int}`.
     *
     * @return int The note's id; 0, which no note has, when the attribute is missing.
     */
    public function noteId(InputValues $inputValues): int
    {
        $attribute = $inputValues->route('id');

        return ctype_digit($attribute)
            ? (int) $attribute
            : 0;
    }

    /**
     * @param InputValues $inputValues The posted note form's values.
     *
     * @return PostedNote The title and the body, trimmed, and why the title is refused.
     */
    public function posted(InputValues $inputValues): PostedNote
    {
        $title = trim($inputValues->posted('title'));

        return new PostedNote($title, trim($inputValues->posted('body')), $this->titleError($title));
    }

    /**
     * @param string $title A posted title, trimmed.
     *
     * @return string Why it is refused; empty when it is fine.
     */
    private function titleError(string $title): string
    {
        if ($title === '') {
            return 'A title is required.';
        }

        return preg_match('/^.{1,200}$/u', $title) === 1
            ? ''
            : 'A title is at most 200 characters.';
    }
}
