<?php

declare(strict_types=1);

namespace R3H6\Oauth2Server\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequestContext;

/***
 *
 * This file is part of the "OAuth2 Server" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 ***/

final class AnonymousResourceRequestTest extends ApplicationTestCase
{
    protected function setUp(): void
    {
        $this->configurationToUseInTestInstance['EXTENSIONS']['oauth2_server']['allowAnonymousResourceRequests'] = '1';
        parent::setUp();
    }

    #[Test]
    public function publicRouteIsAccessibleWithoutToken(): void
    {
        $response = $this->requestResource('/test/public');

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('Hello World!', (string)$response->getBody());
    }

    public static function protectedPaths(): array
    {
        return [
            'default constraint' => ['/api'],
            'scope constraint' => ['/test/valid-scopes'],
        ];
    }

    #[Test]
    #[DataProvider('protectedPaths')]
    public function protectedRouteIsDeniedWithoutToken(string $path): void
    {
        $response = $this->requestResource($path);

        self::assertAccessDenied($response);
    }

    public static function invalidAuthorizationHeaders(): array
    {
        return [
            'malformed token' => ['Bearer invalid'],
            'empty token' => ['Bearer '],
            'basic authentication' => ['Basic dXNlcjpwYXNz'],
            // The token is not in the database and therefore considered revoked
            'revoked token' => ['Bearer ' . self::ACCESS_TOKEN],
        ];
    }

    #[Test]
    #[DataProvider('invalidAuthorizationHeaders')]
    public function publicRouteIsDeniedForInvalidAuthorization(string $authorization): void
    {
        $response = $this->requestResource('/test/public', $authorization);

        self::assertAccessDenied($response);
    }

    #[Test]
    public function protectedRouteIsAccessibleWithValidToken(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Database/accessToken.csv');

        $response = $this->requestResource('/test/valid-scopes', 'Bearer ' . self::ACCESS_TOKEN);

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('Hello World!', (string)$response->getBody());
    }

    private function requestResource(string $path, ?string $authorization = null): ResponseInterface
    {
        $request = (new InternalRequest('https://localhost' . $path))
            ->withMethod('POST')
            ->withQueryParams(['type' => 1719943655786]);
        if ($authorization !== null) {
            $request = $request->withHeader('Authorization', $authorization);
        }

        return $this->executeFrontendSubRequest($request, new InternalRequestContext());
    }

    private static function assertAccessDenied(ResponseInterface $response): void
    {
        self::assertSame(401, $response->getStatusCode());
        self::assertStringContainsString('access_denied', (string)$response->getBody());
    }
}
