<?php

declare(strict_types=1);

namespace App\Site\Service;

use AIC\Database\Contracts\QueryException;
use AIC\Notification\Application\Notifier;
use AIC\Notification\Contracts\Notification;
use InvalidArgumentException;
use JsonException;

/**
 * The demo user's notification (#48): built and sent by mail and to the database here, since a module builds a
 * notification only in a Service (#388).
 */
final readonly class DemoNotices
{
    /**
     * The demo's recipient, by user id and by mail.
     */
    public const string USER = 'demo';

    /**
     * @param Notifier $notifier Queues the deliveries.
     */
    public function __construct(
        private Notifier $notifier,
    ) {
    }

    /**
     * @param string $message What the visitor wrote; empty for the default text.
     *
     * @throws JsonException            When a payload cannot be encoded.
     * @throws QueryException           When a job cannot be queued.
     * @throws InvalidArgumentException When a constructed value or argument is invalid.
     */
    public function send(string $message): void
    {
        $body = $message === ''
            ? 'This went out by mail and to the database.'
            : $message;
        $notification = new Notification(self::USER, 'demo@aic-nextgen.test', 'Hello from AIC', $body, '/notifications');
        $this->notifier->send($notification, ['mail', 'database']);
    }
}
