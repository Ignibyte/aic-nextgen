<?php

declare(strict_types=1);

namespace Gates\Domain;

/**
 * Where gate:23 runs the two sites, read at its entry script: the environment
 * both get, whether Postgres answers, the two local ports, and the app's
 * request body cap (#196), which each server is started to let through and
 * the compiled site's heap is sized for (#198).
 */
final readonly class NativeSiteSetup
{
    /**
     * What each server takes above the app's cap, so a body just over it reaches the app's own 413.
     */
    private const int HEADROOM = 1_048_576;

    /**
     * The compiled site's heap beyond the copies of a body it may hold (#198).
     */
    private const int HEAP_FLOOR = 67_108_864;

    /**
     * How many copies of the largest body the heap holds: the raw body, its parsed form and the app's own.
     */
    private const int BODY_COPIES = 4;

    /**
     * @param array<string, string> $env          The environment both sites run with (the `PG*` settings among it).
     * @param string                $database     The Postgres address the sites use, `host:port`.
     * @param bool                  $reachable    Whether Postgres answered at that address.
     * @param int                   $phpPort      The interpreted site's port.
     * @param int                   $nativePort   The compiled site's port.
     * @param int                   $maxBodyBytes The app's request body cap, `AppConfig::$maxBodyBytes`.
     * @param int                   $stubPort     The stub upstream's port (#305); 0 for none.
     * @param array{int, int}       $socketPorts  The PHP socket server's port, then the compiled one's (#32); 0 for none.
     */
    public function __construct(
        public array $env,
        public string $database,
        public bool $reachable,
        public int $phpPort,
        public int $nativePort,
        public int $maxBodyBytes,
        public int $stubPort = 0,
        public array $socketPorts = [0, 0],
    ) {
    }

    /**
     * @return list<string> The compiled server's capacity (#206): 2 workers of 8 handlers each, since every open
     *                      event stream holds a handler until its connection ends, a left page's included.
     */
    public function nativeCapacity(): array
    {
        return ['--workers', '2', '--handler-concurrency', '8'];
    }

    /**
     * @return list<string> The compiled server's arguments for the cap.
     */
    public function nativeLimit(): array
    {
        return ['--max-body-size', (string) ($this->maxBodyBytes + self::HEADROOM)];
    }

    /**
     * @return list<string> The compile's heap flag (#198): elephc's 8 MB default cannot hold a body near the cap.
     */
    public function heapLimit(): array
    {
        return ['--heap-size=' . (self::HEAP_FLOOR + self::BODY_COPIES * $this->maxBodyBytes)];
    }

    /**
     * @return list<string> php -S's arguments for the cap: the whole body, and one file up to the cap.
     */
    public function phpLimit(): array
    {
        return [
            '-d',
            'post_max_size=' . ($this->maxBodyBytes + self::HEADROOM),
            '-d',
            'upload_max_filesize=' . $this->maxBodyBytes,
        ];
    }

    /**
     * @return bool Whether the sites run on SQLite (#372): `AIC_DB=sqlite` in their environment.
     */
    public function sqlite(): bool
    {
        return ($this->env['AIC_DB'] ?? '') === 'sqlite';
    }
}
