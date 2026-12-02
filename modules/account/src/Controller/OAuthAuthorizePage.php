<?php

declare(strict_types=1);

namespace App\Account\Controller;

use AIC\Access\Application\Actors;
use AIC\Controller\Application\PageDocuments;
use AIC\Controller\Contracts\Page;
use AIC\Controller\Contracts\PageResponse;
use AIC\Database\Contracts\QueryException;
use AIC\Form\Application\FormTokens;
use AIC\OAuth\Application\Authorizations;
use AIC\OAuth\Contracts\OAuthRefusedException;
use App\Account\Form\ConsentForm;
use LogicException;
use Override;
use Psr\Http\Message\ServerRequestInterface;

/**
 * `GET` and `POST /oauth/authorize` (#331), the authorization endpoint for a
 * signed-in person: the consent page and its decision, or the client's error,
 * or the refusal. The request is checked (again, for the post, from the form)
 * by `Authorizations`; an unknown client or redirect URI is refused here, 400;
 * another fault goes back to the client with its error.
 */
final readonly class OAuthAuthorizePage implements Page
{
    /**
     * @param PageDocuments  $pageDocuments  Makes the pages.
     * @param Authorizations $authorizations Checks the request and answers it.
     * @param Actors         $actors         The person.
     * @param ConsentForm    $consentForm    The pages' parts.
     * @param FormTokens     $formTokens     The visitor's CSRF token, for the form.
     */
    public function __construct(
        private PageDocuments $pageDocuments,
        private Authorizations $authorizations,
        private Actors $actors,
        private ConsentForm $consentForm,
        private FormTokens $formTokens,
    ) {
    }

    /**
     * @param ServerRequestInterface $serverRequest The authorization request, or the decision past the CSRF check.
     *
     * @throws QueryException When the clients, the roles or the code cannot be read or written.
     * @throws LogicException When the request carries no session.
     *
     * @return PageResponse The consent page, 303 back to the client, or the refusal.
     */
    #[Override]
    public function page(ServerRequestInterface $serverRequest): PageResponse
    {
        try {
            $authorizationRequest = $this->authorizations->read($serverRequest);
        } catch (OAuthRefusedException $oAuthRefusedException) {
            return $this->pageDocuments->content($this->consentForm->refused($oAuthRefusedException->description), 400, 'Authorization');
        }

        if ($authorizationRequest->refusal !== '') {
            return $this->authorizations->refuse($authorizationRequest, $authorizationRequest->refusal);
        }

        $actor = $this->actors->actor($serverRequest);

        if ($serverRequest->getMethod() === 'POST') {
            return $this->authorizations->decide($serverRequest, $authorizationRequest, $actor);
        }

        $grantable = $this->authorizations->grantable($authorizationRequest, $actor);
        $components = $this->consentForm->consent($this->formTokens->guard($serverRequest), $authorizationRequest, $grantable);

        return $this->pageDocuments->content($components, 200, 'Authorization');
    }
}
