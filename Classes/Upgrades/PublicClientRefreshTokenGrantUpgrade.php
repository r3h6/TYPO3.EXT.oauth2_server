<?php

declare(strict_types=1);

namespace R3H6\Oauth2Server\Upgrades;

use R3H6\Oauth2Server\Domain\Oauth\GrantTypes;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Install\Attribute\UpgradeWizard;
use TYPO3\CMS\Install\Updates\DatabaseUpdatedPrerequisite;
use TYPO3\CMS\Install\Updates\UpgradeWizardInterface;

/***
 *
 * This file is part of the "OAuth2 Server" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 ***/

/**
 * Grant types were not enforced for public clients before version 3.0,
 * so they could refresh their tokens without the refresh token grant.
 */
#[UpgradeWizard('oauth2ServerPublicClientRefreshTokenGrant')]
final class PublicClientRefreshTokenGrantUpgrade implements UpgradeWizardInterface
{
    private const TABLE = 'tx_oauth2server_domain_model_client';

    public function __construct(private readonly ConnectionPool $connectionPool) {}

    public function getTitle(): string
    {
        return 'OAuth2 Server: Allow public clients to refresh their tokens';
    }

    public function getDescription(): string
    {
        return 'Adds the refresh token grant to public clients which use the authorization code or password grant.';
    }

    public function updateNecessary(): bool
    {
        return $this->findGrantTypesToMigrate() !== [];
    }

    public function executeUpdate(): bool
    {
        $connection = $this->connectionPool->getConnectionForTable(self::TABLE);
        foreach ($this->findGrantTypesToMigrate() as $uid => $grantTypes) {
            $connection->update(
                self::TABLE,
                ['grant_type' => $grantTypes . ',' . GrantTypes::REFRESH_TOKEN->value],
                ['uid' => $uid]
            );
        }
        return true;
    }

    /**
     * @return string[]
     */
    public function getPrerequisites(): array
    {
        return [DatabaseUpdatedPrerequisite::class];
    }

    /**
     * @return array<int, string> Grant types by client uid
     */
    private function findGrantTypesToMigrate(): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $queryBuilder->getRestrictions()->removeAll()->add(new DeletedRestriction());
        $clients = $queryBuilder
            ->select('uid', 'grant_type')
            ->from(self::TABLE)
            ->where($queryBuilder->expr()->eq('is_confidential', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)))
            ->executeQuery()
            ->fetchAllAssociative();

        $grantTypesByUid = [];
        foreach ($clients as $client) {
            $grantTypes = (string)$client['grant_type'];
            $issuesRefreshTokens = GeneralUtility::inList($grantTypes, GrantTypes::AUTHORIZATION_CODE->value)
                || GeneralUtility::inList($grantTypes, GrantTypes::PASSWORD->value);
            if ($issuesRefreshTokens && !GeneralUtility::inList($grantTypes, GrantTypes::REFRESH_TOKEN->value)) {
                $grantTypesByUid[(int)$client['uid']] = $grantTypes;
            }
        }
        return $grantTypesByUid;
    }
}
