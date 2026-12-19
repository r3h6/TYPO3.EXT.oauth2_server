<?php

declare(strict_types=1);

namespace R3H6\Oauth2Server\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Scheduler\Task\TableGarbageCollectionTask;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/***
 *
 * This file is part of the "OAuth2 Server" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 ***/

final class TokenGarbageCollectionTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['scheduler'];
    protected array $testExtensionsToLoad = ['typo3conf/ext/oauth2_server'];

    /**
     * @return array<string, array{string}>
     */
    public static function tokenTables(): array
    {
        return [
            'access tokens' => ['tx_oauth2server_domain_model_accesstoken'],
            'auth codes' => ['tx_oauth2server_domain_model_authcode'],
            'refresh tokens' => ['tx_oauth2server_domain_model_refreshtoken'],
        ];
    }

    #[Test]
    #[DataProvider('tokenTables')]
    public function expiredTokensAreRemoved(string $table): void
    {
        $connection = $this->getConnectionPool()->getConnectionForTable($table);
        $connection->insert($table, ['identifier' => 'expired', 'expires_at' => time() - 3 * 86400]);
        $connection->insert($table, ['identifier' => 'valid', 'expires_at' => time() + 86400]);

        $task = new TableGarbageCollectionTask();
        $task->table = $table;
        $task->execute();

        self::assertSame(
            ['valid'],
            $connection->select(['identifier'], $table)->fetchFirstColumn()
        );
    }
}
