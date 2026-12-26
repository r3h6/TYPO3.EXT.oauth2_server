<?php

declare(strict_types=1);

namespace R3H6\Oauth2Server\Tests\Functional;

use Defuse\Crypto\Crypto;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\HttpFoundation\Response;
use TYPO3\CMS\Core\Http\StreamFactory;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequestContext;

/***
 *
 * This file is part of the "OAuth2 Server" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 *  (c) 2020
 *
 ***/

final class RevokeTokenTest extends ApplicationTestCase
{
    private const ACCESS_TOKEN_CLIENT = 'fc17757d-aa0c-481d-96d7-c2504ce7199f';
    private const REFRESH_TOKEN_CLIENT = 'a491f467-deaa-4bd1-b095-43811001f2b4';

    #[Test]
    public function revokeAccessToken(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Database/accessToken.csv');
        $request = (new InternalRequest('https://localhost/oauth2/revoke'))
            ->withMethod('POST')
            ->withHeader('Content-Type', 'application/x-www-form-urlencoded')
            ->withHeader('Authorization', 'Basic ' . base64_encode('fc17757d-aa0c-481d-96d7-c2504ce7199f:Password1!'))
            ->withBody((new StreamFactory())->createStream(http_build_query([
                'token' => self::ACCESS_TOKEN,
            ])));

        $context = new InternalRequestContext();
        $response = $this->executeFrontendSubRequest($request, $context);
        self::assertSame(Response::HTTP_OK, $response->getStatusCode(), 'Response: ' . $response->getBody());
        $this->assertCSVDataSet(__DIR__ . '/Assertions/revokedAccessToken.csv');
    }

    #[Test]
    public function revokeRefreshToken(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Database/refreshToken.csv');
        $request = (new InternalRequest('https://localhost/oauth2/revoke'))
            ->withMethod('POST')
            ->withHeader('Content-Type', 'application/x-www-form-urlencoded')
            ->withHeader('Authorization', 'Basic ' . base64_encode('a491f467-deaa-4bd1-b095-43811001f2b4:Password1!'))
            ->withBody((new StreamFactory())->createStream(http_build_query([
                'token' => self::REFRESH_TOKEN,
            ])));

        $context = new InternalRequestContext();
        $response = $this->executeFrontendSubRequest($request, $context);
        self::assertSame(Response::HTTP_OK, $response->getStatusCode(), 'Response: ' . $response->getBody());
        $this->assertCSVDataSet(__DIR__ . '/Assertions/revokedRefreshToken.csv');
    }

    #[Test]
    public function publicClientRevokesAccessTokenWithoutSecret(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Database/accessToken.csv');
        $this->makeClientPublic(self::ACCESS_TOKEN_CLIENT);

        $response = $this->requestRevocation([
            'token' => self::ACCESS_TOKEN,
            'client_id' => self::ACCESS_TOKEN_CLIENT,
        ]);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode(), 'Response: ' . $response->getBody());
        $this->assertCSVDataSet(__DIR__ . '/Assertions/revokedAccessToken.csv');
    }

    #[Test]
    public function publicClientRevokesRefreshTokenWithoutSecret(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Database/refreshToken.csv');
        $this->makeClientPublic(self::REFRESH_TOKEN_CLIENT);

        $response = $this->requestRevocation([
            'token' => self::REFRESH_TOKEN,
            'client_id' => self::REFRESH_TOKEN_CLIENT,
        ]);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode(), 'Response: ' . $response->getBody());
        $this->assertCSVDataSet(__DIR__ . '/Assertions/revokedRefreshToken.csv');
    }

    #[Test]
    public function publicClientCannotRevokeAccessTokenOfAnotherClient(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Database/accessToken.csv');
        $this->makeClientPublic(self::REFRESH_TOKEN_CLIENT);

        $response = $this->requestRevocation([
            'token' => self::ACCESS_TOKEN,
            'client_id' => self::REFRESH_TOKEN_CLIENT,
        ]);

        self::assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
        self::assertStringContainsString('access_denied', (string)$response->getBody());
        $this->assertCSVDataSet(__DIR__ . '/../Fixtures/Database/accessToken.csv');
    }

    #[Test]
    public function publicClientCannotRevokeRefreshTokenOfAnotherClient(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Database/refreshToken.csv');
        $this->makeClientPublic(self::ACCESS_TOKEN_CLIENT);

        $response = $this->requestRevocation([
            'token' => self::REFRESH_TOKEN,
            'client_id' => self::ACCESS_TOKEN_CLIENT,
        ]);

        self::assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
        self::assertStringContainsString('access_denied', (string)$response->getBody());
        $this->assertCSVDataSet(__DIR__ . '/../Fixtures/Database/refreshToken.csv');
    }

    #[Test]
    public function accessTokenWithForgedSignatureIsNotRevoked(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Database/accessToken.csv');
        $this->makeClientPublic(self::ACCESS_TOKEN_CLIENT);
        [$header, $claims] = explode('.', self::ACCESS_TOKEN);

        $response = $this->requestRevocation([
            'token' => $header . '.' . $claims . '.' . rtrim(strtr(base64_encode('forged'), '+/', '-_'), '='),
            'client_id' => self::ACCESS_TOKEN_CLIENT,
        ]);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode(), 'Response: ' . $response->getBody());
        $this->assertCSVDataSet(__DIR__ . '/../Fixtures/Database/accessToken.csv');
    }

    #[Test]
    public function accessTokenIsRevokedDespiteWrongTokenTypeHint(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Database/accessToken.csv');

        $response = $this->requestRevocation([
            'token' => self::ACCESS_TOKEN,
            'token_type_hint' => 'refresh_token',
            'client_id' => self::ACCESS_TOKEN_CLIENT,
            'client_secret' => 'Password1!',
        ]);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode(), 'Response: ' . $response->getBody());
        $this->assertCSVDataSet(__DIR__ . '/Assertions/revokedAccessToken.csv');
    }

    #[Test]
    public function refreshTokenIsRevokedDespiteWrongTokenTypeHint(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Database/refreshToken.csv');

        $response = $this->requestRevocation([
            'token' => self::REFRESH_TOKEN,
            'token_type_hint' => 'access_token',
            'client_id' => self::REFRESH_TOKEN_CLIENT,
            'client_secret' => 'Password1!',
        ]);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode(), 'Response: ' . $response->getBody());
        $this->assertCSVDataSet(__DIR__ . '/Assertions/revokedRefreshToken.csv');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidTokens(): array
    {
        return [
            'random string' => ['invalid'],
            'modified refresh token' => [substr(self::REFRESH_TOKEN, 0, -4) . '0000'],
            'JWT without signature' => [substr(self::ACCESS_TOKEN, 0, (int)strrpos(self::ACCESS_TOKEN, '.'))],
            'undecodable JWT' => ['a.b.c'],
        ];
    }

    /**
     * RFC 7009, section 2.2
     */
    #[Test]
    #[DataProvider('invalidTokens')]
    public function revocationOfInvalidTokenSucceeds(string $token): void
    {
        $response = $this->requestRevocation([
            'token' => $token,
            'client_id' => self::ACCESS_TOKEN_CLIENT,
            'client_secret' => 'Password1!',
        ]);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode(), 'Response: ' . $response->getBody());
    }

    #[Test]
    public function revocationOfAuthorizationCodeSucceeds(): void
    {
        $payload = json_encode(['client_id' => self::ACCESS_TOKEN_CLIENT, 'auth_code_id' => 'code'], JSON_THROW_ON_ERROR);

        $response = $this->requestRevocation([
            'token' => Crypto::encryptWithPassword($payload, $GLOBALS['TYPO3_CONF_VARS']['SYS']['encryptionKey']),
            'client_id' => self::ACCESS_TOKEN_CLIENT,
            'client_secret' => 'Password1!',
        ]);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode(), 'Response: ' . $response->getBody());
    }

    /**
     * @return array<string, array{array<string, string>}>
     */
    public static function missingTokens(): array
    {
        return [
            'no token' => [[]],
            'empty token' => [['token' => '']],
        ];
    }

    /**
     * @param array<string, string> $parameters
     */
    #[Test]
    #[DataProvider('missingTokens')]
    public function revocationWithoutTokenIsRejected(array $parameters): void
    {
        $response = $this->requestRevocation($parameters + [
            'client_id' => self::ACCESS_TOKEN_CLIENT,
            'client_secret' => 'Password1!',
        ]);

        self::assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        self::assertStringContainsString('invalid_request', (string)$response->getBody());
    }

    /**
     * @return array<string, array{array<string, string>}>
     */
    public static function invalidClientCredentials(): array
    {
        return [
            'confidential client without secret' => [['client_id' => self::ACCESS_TOKEN_CLIENT]],
            'confidential client with wrong secret' => [['client_id' => self::ACCESS_TOKEN_CLIENT, 'client_secret' => 'wrong']],
            'unknown client' => [['client_id' => 'unknown']],
            'no client' => [[]],
        ];
    }

    /**
     * @param array<string, string> $credentials
     */
    #[Test]
    #[DataProvider('invalidClientCredentials')]
    public function revocationWithInvalidClientCredentialsIsRejected(array $credentials): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Database/accessToken.csv');

        $response = $this->requestRevocation(['token' => self::ACCESS_TOKEN] + $credentials);

        self::assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
        self::assertStringContainsString('invalid_client', (string)$response->getBody());
        $this->assertCSVDataSet(__DIR__ . '/../Fixtures/Database/accessToken.csv');
    }

    #[Test]
    public function basicAuthorizationWithoutSecretIsRejectedForConfidentialClient(): void
    {
        $request = (new InternalRequest('https://localhost/oauth2/revoke'))
            ->withMethod('POST')
            ->withHeader('Content-Type', 'application/x-www-form-urlencoded')
            ->withHeader('Authorization', 'Basic ' . base64_encode(self::ACCESS_TOKEN_CLIENT))
            ->withBody((new StreamFactory())->createStream(http_build_query(['token' => self::ACCESS_TOKEN])));

        $response = $this->executeFrontendSubRequest($request, new InternalRequestContext());

        self::assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
        self::assertStringContainsString('invalid_client', (string)$response->getBody());
    }

    private function makeClientPublic(string $clientIdentifier): void
    {
        $this->getConnectionPool()
            ->getConnectionForTable('tx_oauth2server_domain_model_client')
            ->update(
                'tx_oauth2server_domain_model_client',
                ['is_confidential' => 0, 'secret' => ''],
                ['identifier' => $clientIdentifier]
            );
    }

    /**
     * @param array<string, string> $parameters
     */
    private function requestRevocation(array $parameters): ResponseInterface
    {
        $request = (new InternalRequest('https://localhost/oauth2/revoke'))
            ->withMethod('POST')
            ->withHeader('Content-Type', 'application/x-www-form-urlencoded')
            ->withBody((new StreamFactory())->createStream(http_build_query($parameters)));

        return $this->executeFrontendSubRequest($request, new InternalRequestContext());
    }
}
