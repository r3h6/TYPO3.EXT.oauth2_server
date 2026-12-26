<?php

declare(strict_types=1);

namespace R3H6\Oauth2Server\Tests\Functional;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;

/***
 *
 * This file is part of the "OAuth2 Server" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 ***/

final class RoutePrefixTest extends ApplicationTestCase
{
    protected function setUp(): void
    {
        $this->configurationToUseInTestInstance['EXTENSIONS']['oauth2_server']['routePrefix'] = 'auth/v1';
        parent::setUp();
    }

    #[Test]
    public function authorizationServerIsAvailableUnderConfiguredPrefix(): void
    {
        $response = $this->executeFrontendSubRequest(
            (new InternalRequest('https://localhost/auth/v1/token'))->withMethod('POST')
        );

        self::assertStringContainsString('unsupported_grant_type', (string)$response->getBody());
    }

    #[Test]
    public function metadataIsAvailableOutsideOfConfiguredPrefix(): void
    {
        $response = $this->executeFrontendSubRequest(
            new InternalRequest('https://localhost/.well-known/oauth-authorization-server')
        );

        self::assertStringContainsString('"https://localhost/auth/v1/token"', (string)$response->getBody());
    }
}
