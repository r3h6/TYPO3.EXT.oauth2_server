<?php

declare(strict_types=1);

namespace R3H6\Oauth2Server\Tests\Functional\Upgrades;

use PHPUnit\Framework\Attributes\Test;
use R3H6\Oauth2Server\Upgrades\PublicClientRefreshTokenGrantUpgrade;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/***
 *
 * This file is part of the "OAuth2 Server" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 ***/

final class PublicClientRefreshTokenGrantUpgradeTest extends FunctionalTestCase
{
    private const TABLE = 'tx_oauth2server_domain_model_client';

    protected array $coreExtensionsToLoad = ['install'];
    protected array $testExtensionsToLoad = ['typo3conf/ext/oauth2_server'];

    #[Test]
    public function refreshTokenGrantIsAddedToPublicClientsIssuingRefreshTokens(): void
    {
        $clients = [
            'public code' => [0, 'authorization_code', 'authorization_code,refresh_token'],
            'public password' => [0, 'password', 'password,refresh_token'],
            'public complete' => [0, 'refresh_token,password', 'refresh_token,password'],
            'public implicit' => [0, 'implicit', 'implicit'],
            'confidential' => [1, 'authorization_code', 'authorization_code'],
        ];
        $connection = $this->getConnectionPool()->getConnectionForTable(self::TABLE);
        foreach ($clients as $name => [$isConfidential, $grantTypes]) {
            $connection->insert(self::TABLE, ['name' => $name, 'is_confidential' => $isConfidential, 'grant_type' => $grantTypes]);
        }
        $subject = new PublicClientRefreshTokenGrantUpgrade($this->get(ConnectionPool::class));

        self::assertTrue($subject->updateNecessary());
        self::assertTrue($subject->executeUpdate());

        self::assertFalse($subject->updateNecessary());
        self::assertEquals(
            array_map(static fn(array $client): string => $client[2], $clients),
            $connection->select(['name', 'grant_type'], self::TABLE)->fetchAllKeyValue()
        );
    }
}
