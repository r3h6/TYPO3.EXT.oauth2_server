<?php

declare(strict_types=1);

namespace R3H6\Oauth2Server\Tests\Functional;

use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use R3H6\Oauth2Server\Controller\MetadataController;
use R3H6\Oauth2Server\Event\BeforeAssembleAuthorizationServerEvent;
use R3H6\Oauth2Server\Event\ModifyAuthorizationServerMetadataEvent;
use R3H6\Oauth2Server\Event\ModifyAuthorizationServerRoutesEvent;
use Symfony\Component\DependencyInjection\Container;
use TYPO3\CMS\Core\EventDispatcher\ListenerProvider;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;

/***
 *
 * This file is part of the "OAuth2 Server" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 ***/

final class AuthorizationServerMetadataTest extends ApplicationTestCase
{
    private const METADATA_URL = 'https://localhost/.well-known/oauth-authorization-server';

    #[Test]
    public function metadataDescribesTheServer(): void
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest(self::METADATA_URL));

        self::assertSame(200, $response->getStatusCode());
        self::assertStringStartsWith('application/json', $response->getHeaderLine('Content-Type'));
        self::assertSame([
            'issuer' => 'https://localhost',
            'authorization_endpoint' => 'https://localhost/oauth2/authorize',
            'token_endpoint' => 'https://localhost/oauth2/token',
            'revocation_endpoint' => 'https://localhost/oauth2/revoke',
            'scopes_supported' => ['api', 'read', 'write'],
            'response_types_supported' => ['code', 'token'],
            'grant_types_supported' => ['client_credentials', 'password', 'authorization_code', 'refresh_token', 'implicit'],
            'token_endpoint_auth_methods_supported' => ['client_secret_basic', 'client_secret_post', 'none'],
            'revocation_endpoint_auth_methods_supported' => ['client_secret_basic', 'client_secret_post', 'none'],
            'code_challenge_methods_supported' => ['S256'],
            'authorization_response_iss_parameter_supported' => true,
        ], $this->decode($response));
    }

    #[Test]
    public function issuerIsTheOriginOfTheRequest(): void
    {
        $metadata = $this->showMetadata('https://user@example.com:8443/.well-known/oauth-authorization-server?foo=bar');

        self::assertSame('https://example.com:8443', $metadata['issuer']);
        self::assertSame('https://example.com:8443/oauth2/token', $metadata['token_endpoint']);
    }

    #[Test]
    public function scopesAreOmittedIfNoneAreConfigured(): void
    {
        self::assertArrayNotHasKey('scopes_supported', $this->showMetadata());
    }

    #[Test]
    public function disabledAuthorizationGrantsAreNotAdvertised(): void
    {
        $this->addListener(
            BeforeAssembleAuthorizationServerEvent::class,
            static function (BeforeAssembleAuthorizationServerEvent $event): void {
                $event->setAuthCodeGrant(null);
                $event->setImplicitGrant(null);
            }
        );

        $metadata = $this->showMetadata();

        self::assertSame(['client_credentials', 'password', 'refresh_token'], $metadata['grant_types_supported']);
        self::assertArrayNotHasKey('response_types_supported', $metadata);
        self::assertArrayNotHasKey('authorization_endpoint', $metadata);
        self::assertArrayNotHasKey('code_challenge_methods_supported', $metadata);
        self::assertArrayNotHasKey('authorization_response_iss_parameter_supported', $metadata);
    }

    #[Test]
    public function removedRevocationRouteIsNotAdvertised(): void
    {
        $this->addListener(
            ModifyAuthorizationServerRoutesEvent::class,
            static fn(ModifyAuthorizationServerRoutesEvent $event) => $event->getRoutes()->remove('oauth_revoke')
        );

        $metadata = $this->showMetadata();

        self::assertArrayNotHasKey('revocation_endpoint', $metadata);
        self::assertArrayNotHasKey('revocation_endpoint_auth_methods_supported', $metadata);
    }

    #[Test]
    public function listenerCanAddMetadata(): void
    {
        $this->addListener(
            ModifyAuthorizationServerMetadataEvent::class,
            static fn(ModifyAuthorizationServerMetadataEvent $event) => $event->setMetadata([
                ...$event->getMetadata(),
                'jwks_uri' => $event->getIssuer() . '/jwks',
            ])
        );

        $metadata = $this->showMetadata();

        self::assertSame('https://localhost/jwks', $metadata['jwks_uri']);
        self::assertSame('https://localhost', $metadata['issuer']);
    }

    /**
     * Listeners registered in a test are not available in frontend sub requests, which use their own container.
     */
    private function showMetadata(string $url = self::METADATA_URL): array
    {
        return $this->decode($this->get(MetadataController::class)->showMetadata(new ServerRequest($url)));
    }

    private function decode(ResponseInterface $response): array
    {
        return json_decode((string)$response->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @param class-string $event
     */
    private function addListener(string $event, \Closure $listener): void
    {
        $container = $this->getContainer();
        self::assertInstanceOf(Container::class, $container);
        $container->set('test-listener', $listener);
        $this->get(ListenerProvider::class)->addListener($event, 'test-listener');
    }
}
