<?php

declare(strict_types=1);

namespace App\Scaffold\Entity;

/**
 * Scaffold Reading: a value of the module, made by bin/aic make:value (#389). Every
 * property is promoted and public, and its constructor body may only guard
 * (#388); whoever builds it computes its values. It is API for the module
 * until the module builds one.
 *
 * @api
 */
final readonly class ScaffoldReading
{
    /**
     * @param string  $label Its label.
     * @param int     $count Its count.
     * @param float   $ratio Its ratio.
     * @param bool    $ready Its ready.
     * @param ?string $note  Its note.
     */
    public function __construct(
        public string $label,
        public int $count,
        public float $ratio,
        public bool $ready,
        public ?string $note,
    ) {
    }
}
