<?php

declare(strict_types=1);

namespace R3H6\Oauth2Server\Domain\Repository;

use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\UserEntityInterface;
use League\OAuth2\Server\Repositories\UserRepositoryInterface;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use R3H6\Oauth2Server\Domain\Model\User;
use TYPO3\CMS\Core\Crypto\PasswordHashing\InvalidPasswordHashException;
use TYPO3\CMS\Core\Crypto\PasswordHashing\PasswordHashFactory;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;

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

class UserRepository implements UserRepositoryInterface, LoggerAwareInterface
{
    use LoggerAwareTrait;

    private const TABLE = 'fe_users';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly PasswordHashFactory $passwordHashFactory,
    ) {}

    public function findByUid(int $uid): ?User
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $foundUid = $queryBuilder
            ->select('uid')
            ->from(self::TABLE)
            ->where($queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT)))
            ->executeQuery()
            ->fetchOne();
        return $foundUid === false ? null : new User((int)$foundUid);
    }

    public function getUserEntityByUserCredentials(string $username, string $password, string $grantType, ClientEntityInterface $clientEntity): ?UserEntityInterface
    {
        $this->logger->debug('Get user', ['username' => $username]);
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $row = $queryBuilder
            ->select('uid', 'password')
            ->from(self::TABLE)
            ->where($queryBuilder->expr()->eq('username', $queryBuilder->createNamedParameter($username)))
            ->executeQuery()
            ->fetchAssociative();
        if ($row === false) {
            $this->logger->debug('No user found', ['username' => $username]);
            return null;
        }

        $hash = (string)$row['password'];
        try {
            $isValid = $this->passwordHashFactory->get($hash, 'FE')->checkPassword($password, $hash);
        } catch (InvalidPasswordHashException) {
            $isValid = false;
        }
        if (!$isValid) {
            $this->logger->debug('Password check failed', ['username' => $username]);
            return null;
        }

        return new User((int)$row['uid']);
    }
}
