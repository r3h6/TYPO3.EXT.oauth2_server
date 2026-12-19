<?php

declare(strict_types=1);

namespace R3H6\Oauth2Server\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Http\StreamFactory;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;

/***
 *
 * This file is part of the "OAuth2 Server" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 ***/

final class ClientGrantTypeTest extends ApplicationTestCase
{
    private const TABLE = 'tx_oauth2server_domain_model_client';
    private const REFRESH_TOKEN_CLIENT = 'a491f467-deaa-4bd1-b095-43811001f2b4';
    private const PASSWORD_CLIENT = 'test0000-0000-0000-0000-000000000004';

    #[Test]
    public function authorizationIsRejectedIfClientDoesNotSupportAuthorizationCode(): void
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest('https://localhost/oauth2/authorize?' . http_build_query([
            'response_type' => 'code',
            'client_id' => 'test0000-0000-0000-0000-000000000003',
            'redirect_uri' => 'https://localhost/redirect',
        ])));

        self::assertSame('', $response->getHeaderLine('Location'));
        self::assertStringContainsString('unauthorized_client', (string)$response->getBody());
    }

    #[Test]
    public function publicClientCannotUseUnsupportedGrantType(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Database/refreshToken.csv');
        $this->updateClient(self::REFRESH_TOKEN_CLIENT, ['is_confidential' => 0, 'grant_type' => 'authorization_code']);

        $response = $this->requestToken([
            'grant_type' => 'refresh_token',
            'refresh_token' => self::REFRESH_TOKEN,
            'client_id' => self::REFRESH_TOKEN_CLIENT,
        ]);

        self::assertStringContainsString('unauthorized_client', (string)$response->getBody());
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function grantTypes(): array
    {
        return [
            'without refresh token grant' => ['password', false],
            'with refresh token grant' => ['password,refresh_token', true],
        ];
    }

    #[Test]
    #[DataProvider('grantTypes')]
    public function refreshTokenIsOnlyIssuedIfClientSupportsIt(string $grantTypes, bool $isRefreshTokenExpected): void
    {
        $this->updateClient(self::PASSWORD_CLIENT, ['grant_type' => $grantTypes]);

        $response = $this->requestToken([
            'grant_type' => 'password',
            'client_id' => self::PASSWORD_CLIENT,
            'client_secret' => 'Password1!',
            'username' => 'kasper',
            'password' => 'Password1!',
        ]);

        $tokens = json_decode((string)$response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('access_token', $tokens);
        self::assertSame($isRefreshTokenExpected, isset($tokens['refresh_token']));
    }

    /**
     * @param array<string, string|int> $values
     */
    private function updateClient(string $identifier, array $values): void
    {
        $this->getConnectionPool()->getConnectionForTable(self::TABLE)->update(self::TABLE, $values, ['identifier' => $identifier]);
    }

    /**
     * @param array<string, string> $parameters
     */
    private function requestToken(array $parameters): ResponseInterface
    {
        return $this->executeFrontendSubRequest(
            (new InternalRequest('https://localhost/oauth2/token'))
                ->withMethod('POST')
                ->withHeader('Content-Type', 'application/x-www-form-urlencoded')
                ->withBody((new StreamFactory())->createStream(http_build_query($parameters)))
        );
    }
}
