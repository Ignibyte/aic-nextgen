<?php

declare(strict_types=1);

namespace App\Site\Controller;

use AIC\Controller\Contracts\Page;
use AIC\Controller\Contracts\PageResponse;
use AIC\Controller\Domain\PageRedirect;
use AIC\Database\Contracts\QueryException;
use AIC\Form\Application\PostedFields;
use App\Site\Service\DemoNotices;
use InvalidArgumentException;
use JsonException;
use Override;
use Psr\Http\Message\ServerRequestInterface;

/**
 * POST /notifications: sends the demo user the posted message by mail and to
 * the database (#48), each delivery a queued job, and goes back.
 */
final readonly class NotificationsPost implements Page
{
    /**
     * @param DemoNotices  $demoNotices  Sends the notification.
     * @param PostedFields $postedFields Reads the message.
     */
    public function __construct(
        private DemoNotices $demoNotices,
        private PostedFields $postedFields = new PostedFields(),
    ) {
    }

    /**
     * @param ServerRequestInterface $serverRequest The posted form, with its `message`.
     *
     * @throws JsonException            When a payload cannot be encoded.
     * @throws QueryException           When a job cannot be queued.
     * @throws InvalidArgumentException When a constructed value or argument is invalid.
     *
     * @return PageResponse 303 to /notifications.
     */
    #[Override]
    public function page(ServerRequestInterface $serverRequest): PageResponse
    {
        $this->demoNotices->send($this->postedFields->value($serverRequest, 'message'));

        return new PageRedirect('/notifications');
    }
}
