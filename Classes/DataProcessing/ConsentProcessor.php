<?php

declare(strict_types=1);

namespace R3H6\Oauth2Server\DataProcessing;

use League\OAuth2\Server\RequestTypes\AuthorizationRequestInterface;
use Psr\Http\Message\ServerRequestInterface;
use R3H6\Oauth2Server\Configuration\Configuration;
use R3H6\Oauth2Server\Session\Session;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\SecurityAspect;
use TYPO3\CMS\Core\Http\PropagateResponseException;
use TYPO3\CMS\Core\Security\RequestToken;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\ContentObject\DataProcessorInterface;
use TYPO3\CMS\Frontend\Controller\ErrorController;

/***
 *
 * This file is part of the "OAuth2 Server" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 ***/

/**
 * Provides the pending authorization request for the consent form.
 */
final class ConsentProcessor implements DataProcessorInterface
{
    public function __construct(
        private readonly Context $context,
        private readonly Configuration $configuration,
        private readonly ErrorController $errorController,
    ) {}

    /**
     * @param array<string, mixed> $contentObjectConfiguration
     * @param array<string, mixed> $processorConfiguration
     * @param array<string, mixed> $processedData
     * @return array<string, mixed>
     */
    public function process(ContentObjectRenderer $cObj, array $contentObjectConfiguration, array $processorConfiguration, array $processedData): array
    {
        $authRequest = $this->getAuthRequest($cObj->getRequest());

        return [
            ...$processedData,
            'authorizeUri' => '/' . trim($this->configuration->getRoutePrefix(), '/') . '/authorize',
            'client' => $authRequest->getClient(),
            'requestToken' => [
                'name' => RequestToken::PARAM_NAME,
                'value' => $this->createRequestToken(),
            ],
            'scopes' => $authRequest->getScopes(),
        ];
    }

    private function getAuthRequest(ServerRequestInterface $request): AuthorizationRequestInterface
    {
        if (!$this->context->getPropertyFromAspect('frontend.user', 'isLoggedIn')) {
            $this->denyAccess($request, 'User is not logged in');
        }
        return Session::fromRequest($request)->get()
            ?? $this->denyAccess($request, 'No authorization request found in session');
    }

    private function denyAccess(ServerRequestInterface $request, string $message): never
    {
        throw new PropagateResponseException($this->errorController->accessDeniedAction($request, $message), 1766188800);
    }

    private function createRequestToken(): string
    {
        $signingProvider = SecurityAspect::provideIn($this->context)->getSigningSecretResolver()->findByType('nonce')
            ?? throw new \LogicException('Request token signing type "nonce" is not available', 1766188801);
        return RequestToken::create('oauth2/consent')->toHashSignedJwt($signingProvider->provideSigningSecret());
    }
}
