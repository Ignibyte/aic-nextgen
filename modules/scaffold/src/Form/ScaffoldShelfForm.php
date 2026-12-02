<?php

declare(strict_types=1);

namespace App\Scaffold\Form;

/**
 * Scaffold Shelf: a Form of the module, made by bin/aic make:form (#389). It checks
 * input the controller hands it as values (`InputValues`, `GuardFields`) and
 * answers a typed value or its errors (#387); it persists nothing and takes no
 * EntityStore. Its methods are the module's to add; it is API for the module
 * until the module calls it.
 *
 * @api
 */
final readonly class ScaffoldShelfForm
{
}
