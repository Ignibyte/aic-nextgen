<?php

declare(strict_types=1);

use App\Note\Migration\CreateStockDaysView;

/*
 * Module code runs no SQL (#358): gate:8's aic.moduleSql refuses, under modules/, a call to
 * Database::fetchOne(), fetchAll() or execute() and a Schema::view() outside the migrations named
 * here. Keeping this file opts the app in; each name is a migration already applied that created a
 * view, kept as history so a fresh database still replays it, and dropped by a later migration.
 */

return [
    CreateStockDaysView::class,
];
