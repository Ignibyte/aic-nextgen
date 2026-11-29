<?php

declare(strict_types=1);

namespace App\Chat\Controller;

use AIC\Config\Domain\AppConfig;
use AIC\Controller\Application\PageDocuments;
use AIC\Controller\Contracts\Page;
use AIC\Controller\Contracts\PageResponse;
use App\Theme\Components\ChatRoom\ChatRoom;
use InvalidArgumentException;
use Override;
use Psr\Http\Message\ServerRequestInterface;

/**
 * GET /chat (#32): the lobby, a ChatRoom whose script talks to `/ws/chat`, on
 * the socket server `AppConfig::$sockets->url` names, or through the proxy on
 * the page's own host when it names none.
 */
final readonly class ChatPage implements Page
{
    /**
     * The room the page joins.
     */
    private const string ROOM = 'lobby';

    /**
     * @param PageDocuments $pageDocuments Makes the page.
     * @param AppConfig     $appConfig     Where the socket server is.
     */
    public function __construct(
        private PageDocuments $pageDocuments,
        private AppConfig $appConfig,
    ) {
    }

    /**
     * @param ServerRequestInterface $serverRequest The request.
     *
     * @throws InvalidArgumentException When a constructed value or argument is invalid.
     *
     * @return PageResponse The page.
     */
    #[Override]
    public function page(ServerRequestInterface $serverRequest): PageResponse
    {
        $data = '{"url":"' . $this->appConfig->sockets->url . '","path":"/ws/chat","room":"' . self::ROOM . '"}';

        return $this->pageDocuments->content([new ChatRoom(self::ROOM, $data)], 200, 'Chat');
    }
}
