<?php

declare(strict_types=1);

namespace AIC\Socket\Domain;

use InvalidArgumentException;

use function preg_match;

/**
 * How the socket server listens (#32): its address, the largest message a
 * frame may carry, the most connections it holds, how often it reads the
 * broadcasts while no connection sends anything, the other sites whose pages
 * may open a connection, and where a page connects when the server is not on
 * the page's own host.
 */
final readonly class SocketConfig
{
    /**
     * An admitted origin: `http(s)://host[:port]`, lower case, no path.
     */
    private const string ORIGIN = '#^https?://[a-z0-9.-]+(:[0-9]{1,5})?$#';

    /**
     * A socket server's base URL: `ws(s)://host[:port]`, lower case, no path.
     */
    private const string URL = '#^wss?://[a-z0-9.-]+(:[0-9]{1,5})?$#';

    /**
     * @param string       $host           The address it listens on; a proxy in front routes `/ws/` to it.
     * @param int          $port           Its port.
     * @param int          $maxFrameBytes  The largest payload a client frame may carry; a larger one closes 1009.
     * @param int          $maxConnections The most open connections; one more is refused 503.
     * @param int          $tickMs         The longest wait for a connection before the broadcasts are read again.
     * @param list<string> $origins        The origins besides the upgrade's own host whose pages may open a
     *                                     connection, each `http(s)://host[:port]`.
     * @param string       $url            Where a page connects, `ws(s)://host[:port]`, the socket's path after
     *                                     it; empty for the page's own host, through the proxy.
     *
     * @throws InvalidArgumentException When a number is out of range, or an origin or the URL is malformed.
     */
    public function __construct(
        public string $host = '127.0.0.1',
        public int $port = 8_091,
        public int $maxFrameBytes = 65_536,
        public int $maxConnections = 256,
        public int $tickMs = 250,
        public array $origins = [],
        public string $url = '',
    ) {
        if ($port < 1 || $port > 65_535 || $maxFrameBytes < 125 || $maxConnections < 1 || $tickMs < 10) {
            throw new InvalidArgumentException('SocketConfig: a port is 1 to 65535, frames hold 125 bytes or more, '
                . 'one connection or more, a tick of 10 ms or more.');
        }

        if (self::malformed($origins, $url)) {
            throw new InvalidArgumentException('SocketConfig: an origin is http(s)://host[:port] and the URL '
                . 'ws(s)://host[:port] or empty, in lower case, with no path.');
        }
    }

    /**
     * @param list<string> $origins The admitted origins.
     * @param string       $url     The socket server's base URL.
     *
     * @return bool Whether an origin, or the URL when set, is not of its form.
     */
    private static function malformed(array $origins, string $url): bool
    {
        foreach ($origins as $origin) {
            if (preg_match(self::ORIGIN, $origin) !== 1) {
                return true;
            }
        }

        return $url !== '' && preg_match(self::URL, $url) !== 1;
    }
}
