<?php

declare(strict_types=1);

namespace {namespace}\Migration;

use AIC\Schema\Contracts\Migration;
use AIC\Schema\Contracts\Schema;
use InvalidArgumentException;
use Override;

/**
 * The exports' table `{table}`, made by bin/aic make:export (#323): each
 * export's uuid and when it was asked for; its repository holds that against
 * the clock (#358).
 */
final readonly class {class} implements Migration
{
    /**
     * @return string The version the ledger records it under.
     */
    #[Override]
    public function version(): string
    {
        return '{version}';
    }

    /**
     * @param Schema $schema Where the migration describes its tables.
     *
     * @throws InvalidArgumentException When the table is malformed.
     */
    #[Override]
    public function describe(Schema $schema): void
    {
        $schema->create('{table}')
            ->column('id', $schema->types()->uuidKey())
            ->timestampTz('created_at')
            ->primary(['id']);
    }
}
