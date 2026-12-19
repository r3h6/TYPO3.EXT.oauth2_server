<?php

declare(strict_types=1);

namespace R3H6\Oauth2Server\Tests\Functional;

use PHPUnit\Framework\Attributes\Test;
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

final class EmptyExtensionConfigurationTest extends ApplicationTestCase
{
    protected function setUp(): void
    {
        // TYPO3 writes the empty defaults of ext_conf_template.txt into the settings
        $this->configurationToUseInTestInstance['EXTENSIONS']['oauth2_server']['privateKey'] = '';
        $this->configurationToUseInTestInstance['EXTENSIONS']['oauth2_server']['publicKey'] = '';
        parent::setUp();
    }

    #[Test]
    public function defaultKeysAreUsedIfExtensionConfigurationIsEmpty(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/Database/accessToken.csv');
        $request = (new InternalRequest('https://localhost/api'))
            ->withMethod('POST')
            ->withQueryParams(['type' => 1719943655786])
            ->withHeader('Authorization', 'Bearer ' . self::ACCESS_TOKEN);

        $response = $this->executeFrontendSubRequest($request, new InternalRequestContext());

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('Hello World!', (string)$response->getBody());
    }
}
