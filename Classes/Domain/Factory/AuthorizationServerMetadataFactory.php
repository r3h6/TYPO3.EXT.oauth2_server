<?php

declare(strict_types=1);

namespace R3H6\Oauth2Server\Domain\Factory;

use Psr\EventDispatcher\EventDispatcherInterface;
use R3H6\Oauth2Server\Configuration\Configuration;
use R3H6\Oauth2Server\Domain\Oauth\GrantTypes;
use R3H6\Oauth2Server\Event\ModifyAuthorizationServerMetadataEvent;
use R3H6\Oauth2Server\Routing\AuthorizationRouter;
use Symfony\Component\Routing\Route;

/***
 *
 * This file is part of the "OAuth2 Server" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 ***/

/**
 * Describes the authorization server for clients (RFC 8414).
 */
class AuthorizationServerMetadataFactory
{
    /**
     * The method "none" stands for public clients, which have no secret.
     */
    private const CLIENT_AUTHENTICATION_METHODS = ['client_secret_basic', 'client_secret_post', 'none'];

    /**
     * The insecure method "plain" is accepted by the server, but not advertised.
     */
    private const CODE_CHALLENGE_METHODS = ['S256'];

    public function __construct(
        private readonly Configuration $configuration,
        private readonly AuthorizationServerFactory $authorizationServerFactory,
        private readonly AuthorizationRouter $router,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function create(string $issuer): array
    {
        $grantTypes = $this->authorizationServerFactory->getEnabledGrantTypes($this->configuration);
        $responseTypes = $this->getResponseTypes($grantTypes);
        $supportsCodeChallenge = in_array(GrantTypes::AUTHORIZATION_CODE->value, $grantTypes, true);
        $routes = $this->router->getRoutes();
        $revocationEndpoint = $this->getEndpoint($issuer, $routes->get('oauth_revoke'));

        $metadata = [
            'issuer' => $issuer,
            'authorization_endpoint' => $responseTypes === [] ? null : $this->getEndpoint($issuer, $routes->get('oauth_authorize')),
            'token_endpoint' => $this->getEndpoint($issuer, $routes->get('oauth_token')),
            'revocation_endpoint' => $revocationEndpoint,
            'scopes_supported' => $this->getScopeIdentifiers(),
            'response_types_supported' => $responseTypes,
            'grant_types_supported' => $grantTypes,
            'token_endpoint_auth_methods_supported' => self::CLIENT_AUTHENTICATION_METHODS,
            'revocation_endpoint_auth_methods_supported' => $revocationEndpoint === null ? [] : self::CLIENT_AUTHENTICATION_METHODS,
            'code_challenge_methods_supported' => $supportsCodeChallenge ? self::CODE_CHALLENGE_METHODS : [],
            'authorization_response_iss_parameter_supported' => $responseTypes === [] ? null : true,
        ];
        // Fields without a value must be omitted (RFC 8414, section 3.2).
        $metadata = array_filter($metadata, static fn(string|array|bool|null $value): bool => $value !== null && $value !== []);

        $event = new ModifyAuthorizationServerMetadataEvent($this->configuration, $issuer, $metadata);
        $this->eventDispatcher->dispatch($event);

        return $event->getMetadata();
    }

    private function getEndpoint(string $issuer, ?Route $route): ?string
    {
        return $route === null ? null : $issuer . $route->getPath();
    }

    /**
     * @param list<string> $grantTypes
     * @return list<string>
     */
    private function getResponseTypes(array $grantTypes): array
    {
        $responseTypes = [
            GrantTypes::AUTHORIZATION_CODE->value => 'code',
            GrantTypes::IMPLICIT->value => 'token',
        ];
        return array_values(array_intersect_key($responseTypes, array_flip($grantTypes)));
    }

    /**
     * @return list<string>
     */
    private function getScopeIdentifiers(): array
    {
        return array_values(array_map(
            static fn(string|array $scope): string => is_array($scope) ? $scope['identifier'] : $scope,
            $this->configuration->getScopes()
        ));
    }
}
