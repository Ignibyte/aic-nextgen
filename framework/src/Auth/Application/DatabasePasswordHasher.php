<?php

declare(strict_types=1);

namespace AIC\Auth\Application;

use AIC\Auth\Contracts\PasswordHasher;
use AIC\Database\Contracts\Database;
use AIC\Database\Contracts\DatabaseDriver;
use AIC\Database\Contracts\QueryException;
use Override;
use SensitiveParameter;

/**
 * The password hasher for the database an app runs on (#371): pgcrypto's
 * bcrypt on Postgres, so the hashes it already holds stay valid, and
 * PBKDF2-SHA256 in PHP on SQLite, which has no pgcrypto. A module binds
 * `PasswordHasher` to it.
 */
final readonly class DatabasePasswordHasher implements PasswordHasher
{
    /**
     * @param Database $database The database.
     */
    public function __construct(
        private Database $database,
    ) {
    }

    /**
     * @param string $password A password.
     *
     * @throws QueryException When Postgres cannot hash it.
     *
     * @return string Its hash.
     */
    #[Override]
    public function hash(#[SensitiveParameter]
        string $password, ): string
    {
        return $this->database->driver() === DatabaseDriver::Sqlite
            ? (new Pbkdf2PasswordHasher())->hash($password)
            : (new PgcryptoPasswordHasher($this->database))->hash($password);
    }

    /**
     * @param string $password A password.
     * @param string $hash     A stored hash.
     *
     * @throws QueryException When Postgres cannot hash it.
     *
     * @return bool Whether the password is the hash's.
     */
    #[Override]
    public function verify(#[SensitiveParameter]
        string $password, string $hash, ): bool
    {
        return $this->database->driver() === DatabaseDriver::Sqlite
            ? (new Pbkdf2PasswordHasher())->verify($password, $hash)
            : (new PgcryptoPasswordHasher($this->database))->verify($password, $hash);
    }
}
