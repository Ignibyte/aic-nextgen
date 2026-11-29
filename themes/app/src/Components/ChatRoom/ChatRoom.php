<?php

declare(strict_types=1);

namespace App\Theme\Components\ChatRoom;

use AIC\Component\Contracts\Component;

/**
 * The chat room (#32), from chat-room.phtml: an element Tessera mounts
 * `assets/components/chat-room.js` on, which opens the room's socket, lists
 * what is said in it, and sends the form's line instead of submitting it.
 */
final readonly class ChatRoom implements Component
{
    /**
     * @param string $room The room joined.
     * @param string $data The script's data, a JSON object: `{"url":"…","path":"/ws/chat","room":"…"}`.
     */
    public function __construct(
        public string $room,
        public string $data,
    ) {
    }
}
