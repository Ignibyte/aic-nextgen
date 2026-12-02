<?php

declare(strict_types=1);

namespace Gates\PhpStan;

/**
 * One plain kind's shape (#388), which `PlainKindShapeRule` holds wherever the kind's classes sit.
 */
interface KindShape
{
    /**
     * @param KindSubject $kindSubject The class.
     *
     * @return bool Whether the shape holds it.
     */
    public function held(KindSubject $kindSubject): bool;

    /**
     * @param KindSubject $kindSubject The class, which the shape holds.
     *
     * @return list<string> What it breaks, in words.
     */
    public function broken(KindSubject $kindSubject): array;

    /**
     * @return string The errors' message, with `%s` for each broken rule.
     */
    public function lead(): string;

    /**
     * @return string The errors' identifier.
     */
    public function identifier(): string;
}
