<?php

declare(strict_types=1);

namespace R3H6\Oauth2Server\Tests\Functional;

use League\OAuth2\Server\AuthorizationServer;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\Repositories\AccessTokenRepositoryInterface;
use PHPUnit\Framework\Attributes\Test;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\NullLogger;
use R3H6\Oauth2Server\Configuration\Configuration;
use R3H6\Oauth2Server\Controller\AuthorizationController;
use R3H6\Oauth2Server\Domain\Repository\AccessTokenRepository;
use R3H6\Oauth2Server\Domain\Repository\UserRepository;
use Symfony\Component\DependencyInjection\Container;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Http\ResponseFactory;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Http\StreamFactory;
use TYPO3\CMS\Core\Session\UserSessionManager;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\Authentication\FrontendUserAuthentication;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;

/***
 *
 * This file is part of the "OAuth2 Server" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 ***/

final class ConsentFlowTest extends ApplicationTestCase
{
    private const CLIENT = 'test0000-0000-0000-0000-000000000001';

    /** @var array<string, string> */
    private array $cookies = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->getConnectionPool()->getConnectionForTable('tt_content')->insert('tt_content', [
            'pid' => 2,
            'CType' => 'oauth2server_consent',
            'colPos' => 0,
        ]);
        $sessionManager = UserSessionManager::create('FE');
        $session = $sessionManager->elevateToFixatedUserSession($sessionManager->createAnonymousSession(), 1);
        $this->cookies = ['fe_typo_user' => $session->getJwt()];
    }

    #[Test]
    public function consentPageShowsClientAndRequestedScopes(): void
    {
        $this->startAuthorization('api read write');

        $response = $this->request('https://localhost/consent');

        $body = (string)$response->getBody();
        self::assertSame(200, $response->getStatusCode(), $body);
        self::assertStringContainsString('<em>Test1</em> requested access to:', $body);
        self::assertMatchesRegularExpression('#<li>\s*api\s*</li>#', $body);
        self::assertMatchesRegularExpression('#<li>\s*Read access\s*</li>#', $body);
        self::assertMatchesRegularExpression('#<li>\s*Write access\s*</li>#', $body);
    }

    #[Test]
    public function consentPageIsDeniedWithoutAuthorizationRequest(): void
    {
        $response = $this->request('https://localhost/consent');

        self::assertSame(403, $response->getStatusCode());
    }

    #[Test]
    public function consentIsRequiredForScopesMissingInValidAccessToken(): void
    {
        $this->insertAccessToken('read');

        $this->startAuthorization('read write');
    }

    #[Test]
    public function consentIsSkippedForScopesCoveredByValidAccessToken(): void
    {
        $this->insertAccessToken('read, write');

        $response = $this->authorize('read');

        self::assertStringStartsWith('https://localhost/redirect?code=', $response->getHeaderLine('Location'), (string)$response->getBody());
    }

    #[Test]
    public function consentCheckUsesReplacedAccessTokenRepository(): void
    {
        $accessTokenRepository = self::createStub(AccessTokenRepository::class);
        $accessTokenRepository->method('hasValidAccessToken')->willReturn(true);
        $container = $this->getContainer();
        self::assertInstanceOf(Container::class, $container);
        $container->set(AccessTokenRepositoryInterface::class, $accessTokenRepository);
        $this->get(Configuration::class)->merge(['loginPageUid' => 1, 'consentPageUid' => 2]);
        $request = (new ServerRequest('https://localhost/oauth2/authorize'))
            ->withCookieParams($this->cookies)
            ->withQueryParams([
                'response_type' => 'code',
                'client_id' => self::CLIENT,
                'redirect_uri' => 'https://localhost/redirect',
                'scope' => 'read',
            ]);
        $request = $request->withAttribute('normalizedParams', NormalizedParams::createFromRequest($request));
        $frontendUser = GeneralUtility::makeInstance(FrontendUserAuthentication::class);
        $frontendUser->start($request);

        $response = $this->get(AuthorizationController::class)->startAuthorization(
            $request
                ->withAttribute('frontend.user', $frontendUser)
                ->withAttribute('site', $this->get(SiteFinder::class)->getSiteByPageId(1))
        );

        self::assertStringStartsWith('https://localhost/redirect?code=', $response->getHeaderLine('Location'), (string)$response->getBody());
    }

    #[Test]
    public function approvedAuthorizationCodeIsExchangedForWorkingAccessToken(): void
    {
        $this->startAuthorization('read');

        $response = $this->submitConsentForm('btn-approve');

        $location = $response->getHeaderLine('Location');
        self::assertStringStartsWith('https://localhost/redirect?code=', $location, (string)$response->getBody());
        $tokens = $this->exchangeCode($this->getQueryParameter($location, 'code'));
        self::assertArrayHasKey('access_token', $tokens);

        $this->cookies = [];
        $resource = $this->executeFrontendSubRequest(
            (new InternalRequest('https://localhost/test/valid-scopes'))
                ->withHeader('Authorization', 'Bearer ' . $tokens['access_token'])
        );
        self::assertStringContainsString('Hello World!', (string)$resource->getBody());
    }

    #[Test]
    public function authorizationCodeCanOnlyBeUsedOnce(): void
    {
        $this->startAuthorization('read');
        $code = $this->getQueryParameter($this->submitConsentForm('btn-approve')->getHeaderLine('Location'), 'code');

        $this->exchangeCode($code);

        self::assertSame('invalid_grant', $this->exchangeCode($code)['error'] ?? null);
    }

    #[Test]
    public function deniedAuthorizationRedirectsWithError(): void
    {
        $this->startAuthorization('read');

        $response = $this->submitConsentForm('btn-deny');

        $location = $response->getHeaderLine('Location');
        self::assertStringStartsWith('https://localhost/redirect', $location, (string)$response->getBody());
        self::assertSame('access_denied', $this->getQueryParameter($location, 'error'));
    }

    #[Test]
    public function approvalWithoutRequestTokenIsRejected(): void
    {
        $this->startAuthorization('read');

        $response = $this->request('https://localhost/oauth2/authorize', []);

        self::assertSame('', $response->getHeaderLine('Location'));
        self::assertStringContainsString('Invalid request token', (string)$response->getBody());
    }

    #[Test]
    public function approvedAuthorizationIdentifiesIssuer(): void
    {
        $this->startAuthorization('read');

        $location = $this->submitConsentForm('btn-approve')->getHeaderLine('Location');

        self::assertSame('https://localhost', $this->getQueryParameter($location, 'iss'));
        self::assertSame('bwqjmz2j2gs', $this->getQueryParameter($location, 'state'));
    }

    #[Test]
    public function deniedAuthorizationIdentifiesIssuer(): void
    {
        $this->startAuthorization('read');

        $location = $this->submitConsentForm('btn-deny')->getHeaderLine('Location');

        self::assertSame('https://localhost', $this->getQueryParameter($location, 'iss'));
    }

    #[Test]
    public function invalidAuthorizationRequestIdentifiesIssuer(): void
    {
        $server = self::createStub(AuthorizationServer::class);
        $server->method('validateAuthorizationRequest')
            ->willThrowException(OAuthServerException::invalidScope('unknown', 'https://localhost/redirect'));
        $controller = new AuthorizationController(
            $this->get(UserRepository::class),
            $this->get(AccessTokenRepository::class),
            $server,
            new NullLogger(),
            new ResponseFactory(),
            $this->get(Configuration::class),
            $this->get(Context::class),
            $this->get(EventDispatcherInterface::class),
        );

        try {
            $controller->startAuthorization(new ServerRequest('https://localhost/oauth2/authorize'));
            self::fail('The authorization request must be rejected');
        } catch (OAuthServerException $exception) {
            $location = $exception->generateHttpResponse(new Response())->getHeaderLine('Location');
        }

        self::assertSame('invalid_scope', $this->getQueryParameter($location, 'error'));
        self::assertSame('https://localhost', $this->getQueryParameter($location, 'iss'));
    }

    #[Test]
    public function implicitAuthorizationIdentifiesIssuerInFragment(): void
    {
        $this->updateClient(['grant_type' => 'implicit', 'skip_consent' => 1]);

        $location = $this->authorize('read', responseType: 'token')->getHeaderLine('Location');

        self::assertNull(parse_url($location, PHP_URL_QUERY));
        parse_str((string)parse_url($location, PHP_URL_FRAGMENT), $parameters);
        self::assertArrayHasKey('access_token', $parameters);
        self::assertSame('https://localhost', $parameters['iss'] ?? null);
    }

    #[Test]
    public function deniedImplicitAuthorizationSendsErrorInFragment(): void
    {
        $this->updateClient(['grant_type' => 'implicit']);
        $response = $this->authorize('read', responseType: 'token');
        self::assertSame('https://localhost/consent', $response->getHeaderLine('Location'), (string)$response->getBody());

        $location = $this->submitConsentForm('btn-deny')->getHeaderLine('Location');

        self::assertNull(parse_url($location, PHP_URL_QUERY));
        parse_str((string)parse_url($location, PHP_URL_FRAGMENT), $parameters);
        self::assertSame('bwqjmz2j2gs', $parameters['state'] ?? null);
        self::assertSame('access_denied', $parameters['error'] ?? null);
        self::assertSame('https://localhost', $parameters['iss'] ?? null);
    }

    #[Test]
    public function issuerIsTheOriginWhereTheAuthorizationWasStarted(): void
    {
        $response = $this->authorize('read', 'https://localhost:8443');
        self::assertSame('https://localhost/consent', $response->getHeaderLine('Location'), (string)$response->getBody());

        $location = $this->submitConsentForm('btn-approve')->getHeaderLine('Location');

        self::assertSame('https://localhost:8443', $this->getQueryParameter($location, 'iss'));
    }

    /**
     * @param array<string, string|int> $values
     */
    private function updateClient(array $values): void
    {
        $table = 'tx_oauth2server_domain_model_client';
        $this->getConnectionPool()->getConnectionForTable($table)->update($table, $values, ['identifier' => self::CLIENT]);
    }

    private function insertAccessToken(string $scopes): void
    {
        $table = 'tx_oauth2server_domain_model_accesstoken';
        $this->getConnectionPool()->getConnectionForTable($table)->insert($table, [
            'identifier' => 'token',
            'expires_at' => time() + 3600,
            'user' => '1',
            'client' => self::CLIENT,
            'scopes' => $scopes,
        ]);
    }

    private function startAuthorization(string $scope): void
    {
        $response = $this->authorize($scope);
        self::assertSame('https://localhost/consent', $response->getHeaderLine('Location'), (string)$response->getBody());
    }

    private function authorize(string $scope, string $origin = 'https://localhost', string $responseType = 'code'): ResponseInterface
    {
        return $this->request($origin . '/oauth2/authorize?' . http_build_query([
            'response_type' => $responseType,
            'client_id' => self::CLIENT,
            'redirect_uri' => 'https://localhost/redirect',
            'state' => 'bwqjmz2j2gs',
            'scope' => $scope,
        ]));
    }

    private function submitConsentForm(string $buttonClass): ResponseInterface
    {
        $document = new \DOMDocument();
        $document->loadHTML((string)$this->request('https://localhost/consent')->getBody(), LIBXML_NOERROR);
        $xpath = new \DOMXPath($document);
        $form = '//form[.//button[@class="' . $buttonClass . '"]]';
        $fields = [];
        foreach ($xpath->query($form . '//input') ?: [] as $input) {
            if ($input instanceof \DOMElement) {
                $fields[$input->getAttribute('name')] = $input->getAttribute('value');
            }
        }
        $action = $xpath->evaluate('string(' . $form . '/@action)');
        self::assertSame('/oauth2/authorize', $action);

        return $this->request('https://localhost' . $action, $fields);
    }

    /**
     * @return array<string, mixed>
     */
    private function exchangeCode(string $code): array
    {
        $response = $this->request('https://localhost/oauth2/token', [
            'grant_type' => 'authorization_code',
            'client_id' => self::CLIENT,
            'client_secret' => 'Password1!',
            'redirect_uri' => 'https://localhost/redirect',
            'code' => $code,
        ]);
        return json_decode((string)$response->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string, string>|null $post
     */
    private function request(string $uri, ?array $post = null): ResponseInterface
    {
        $request = (new InternalRequest($uri))->withCookieParams($this->cookies);
        if ($post !== null) {
            $request = $request
                ->withMethod('POST')
                ->withHeader('Content-Type', 'application/x-www-form-urlencoded')
                ->withBody((new StreamFactory())->createStream(http_build_query($post)));
        }
        $response = $this->executeFrontendSubRequest($request);
        foreach ($response->getHeader('Set-Cookie') as $cookie) {
            [$name, $value] = explode('=', explode(';', $cookie)[0], 2);
            $this->cookies[$name] = urldecode($value);
        }
        return $response;
    }

    private function getQueryParameter(string $uri, string $name): string
    {
        parse_str((string)parse_url($uri, PHP_URL_QUERY), $parameters);
        self::assertIsString($parameters[$name] ?? null, $name . ' is missing in ' . $uri);
        return $parameters[$name];
    }
}
