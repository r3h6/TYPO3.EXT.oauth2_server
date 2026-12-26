<?php

declare(strict_types=1);

namespace R3H6\Oauth2Server\Domain\Repository;

use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\SingletonInterface;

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

abstract class AbstractTokenRepository implements SingletonInterface, LoggerAwareInterface
{
    use LoggerAwareTrait;

    protected const TABLE = '';

    public function __construct(protected readonly ConnectionPool $connectionPool) {}

    /**
     * @param array<string, string|int> $values
     */
    protected function insert(array $values): void
    {
        $now = time();
        $this->connectionPool
            ->getConnectionForTable(static::TABLE)
            ->insert(static::TABLE, ['pid' => 0, 'crdate' => $now, 'tstamp' => $now] + $values);
    }

    protected function revoke(string $identifier): void
    {
        $this->logger->debug('Revoke token', ['table' => static::TABLE, 'identifier' => $identifier]);
        $affectedRows = $this->connectionPool
            ->getConnectionForTable(static::TABLE)
            ->update(static::TABLE, ['revoked' => 1, 'tstamp' => time()], ['identifier' => $identifier]);
        if ($affectedRows === 0) {
            $this->logger->warning('Token not found', ['table' => static::TABLE, 'identifier' => $identifier]);
        }
    }

    /**
     * Expired tokens are excluded by the default restrictions and count as revoked, like unknown ones.
     */
    protected function isRevoked(string $identifier): bool
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(static::TABLE);
        $revoked = $queryBuilder
            ->select('revoked')
            ->from(static::TABLE)
            ->where($queryBuilder->expr()->eq('identifier', $queryBuilder->createNamedParameter($identifier)))
            ->executeQuery()
            ->fetchOne();
        if ($revoked === false) {
            $this->logger->warning('Token not found', ['table' => static::TABLE, 'identifier' => $identifier]);
            return true;
        }
        return (bool)$revoked;
    }
}
