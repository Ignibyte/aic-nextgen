<?php

declare(strict_types=1);

namespace AIC\Auth\Application;

use AIC\Auth\Contracts\PasswordHasher;
use Override;
use SensitiveParameter;

use function base64_decode;
use function base64_encode;
use function explode;
use function hash_equals;
use function hash_hmac;
use function is_array;
use function is_int;
use function is_string;
use function pack;
use function random_bytes;
use function str_starts_with;
use function unpack;

/**
 * Hashes passwords with PBKDF2-SHA256 in PHP (#371): 600,000 rounds over a
 * 16-byte random salt, one 32-byte block, written as
 * `$pbkdf2-sha256$600000$<salt>$<key>` in base64. It is RFC 8018's PBKDF2
 * through `hash_hmac()`, which compiles natively, where elephc has neither
 * `password_hash()` nor `hash_pbkdf2()`; the result matches `hash_pbkdf2()`.
 * The rounds XOR as 32-bit words: elephc has no bitwise operators on strings.
 * The database's own hasher is the SQLite one.
 */
final readonly class Pbkdf2PasswordHasher implements PasswordHasher
{
    private const string PREFIX = '$pbkdf2-sha256$';

    private const int ROUNDS = 600_000;

    /**
     * @param string $password A password.
     *
     * @return string Its hash, with its rounds and salt.
     */
    #[Override]
    public function hash(#[SensitiveParameter]
        string $password, ): string
    {
        $salt = random_bytes(16);

        $key = self::derived($password, $salt, self::ROUNDS);

        return self::PREFIX . self::ROUNDS . '$' . base64_encode($salt) . '$' . base64_encode($key);
    }

    /**
     * @param string $password A password.
     * @param string $hash     A stored hash this class wrote.
     *
     * @return bool Whether the password is the hash's, compared in constant time; false for a hash of another form.
     */
    #[Override]
    public function verify(#[SensitiveParameter]
        string $password, string $hash, ): bool
    {
        [$salt, $key] = self::parts($hash);

        if ($salt === '') {
            return false;
        }

        return hash_equals($key, self::derived($password, $salt, self::ROUNDS));
    }

    /**
     * @param string $hash A stored hash.
     *
     * @return array{string, string} Its salt and key; an empty salt for a hash of another form.
     */
    private static function parts(string $hash): array
    {
        $parts = explode('$', $hash, 5);

        if (!str_starts_with($hash, self::PREFIX) || ($parts[2] ?? '') !== (string) self::ROUNDS) {
            return ['', ''];
        }

        $salt = base64_decode($parts[3] ?? '', true);
        $key = base64_decode($parts[4] ?? '', true);

        return is_string($salt) && is_string($key)
            ? [$salt, $key]
            : ['', ''];
    }

    /**
     * @param string $password The password, PBKDF2's key.
     * @param string $salt     The salt.
     * @param int    $rounds   How many HMAC rounds.
     *
     * @return string The first 32-byte block: U1 xor U2 xor … xor Un, U1 = HMAC(password, salt || INT(1)).
     */
    private static function derived(#[SensitiveParameter]
        string $password, string $salt, int $rounds, ): string
    {
        $round = hash_hmac('sha256', $salt . "\x00\x00\x00\x01", $password, true);
        $block = self::words($round);

        for ($count = 1; $count < $rounds; $count += 1) {
            $round = hash_hmac('sha256', $round, $password, true);
            $next = self::words($round);

            for ($word = 0; $word < 8; $word += 1) {
                $block[$word] = ($block[$word] ?? 0) ^ ($next[$word] ?? 0);
            }
        }

        $derived = '';

        foreach ($block as $value) {
            $derived .= pack('N', $value);
        }

        return $derived;
    }

    /**
     * @param string $bytes A 32-byte HMAC.
     *
     * @return list<int> Its eight big-endian 32-bit words, which XOR as integers: elephc has no bitwise operators on
     *                   strings.
     */
    private static function words(string $bytes): array
    {
        $words = [];
        $values = unpack('N8', $bytes);

        if (!is_array($values)) {
            return $words;
        }

        foreach ($values as $value) {
            if (!is_int($value)) {
                continue;
            }

            $words[] = $value;
        }

        return $words;
    }
}
