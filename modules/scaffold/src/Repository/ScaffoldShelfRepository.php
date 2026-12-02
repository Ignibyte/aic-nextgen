<?php

declare(strict_types=1);

namespace App\Scaffold\Repository;

/**
 * Scaffold Shelf: a Repository of the module, made by bin/aic make:repository (#389).
 * It reads and writes entities (#388): its constructor takes the entity store,
 * entity types, other repositories and the clock, and its public methods answer
 * scalars, arrays, rows or entity classes. Its methods are the module's to add;
 * it is API for the module until the module calls it.
 *
 * @api
 */
final readonly class ScaffoldShelfRepository
{
}
