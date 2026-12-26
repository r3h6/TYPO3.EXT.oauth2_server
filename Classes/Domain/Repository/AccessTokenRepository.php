<?php

declare(strict_types=1);

namespace R3H6\Oauth2Server\Domain\Repository;

use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Repositories\AccessTokenRepositoryInterface;
use R3H6\Oauth2Server\Domain\Model\AccessToken;
use R3H6\Oauth2Server\Utility\ScopeUtility;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Utility\GeneralUtility;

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

class AccessTokenRepository extends AbstractTokenRepository implements AccessTokenRepositoryInterface
{
    protected const TABLE = 'tx_oauth2server_domain_model_accesstoken';

    public function getNewToken(ClientEntityInterface $clientEntity, array $scopes, ?string $userIdentifier = null): AccessTokenEntityInterface
    {
        $this->logger->debug('Get new token', ['client' => $clientEntity->getIdentifier(), 'scopes' => $scopes, 'userIdentifier' => $userIdentifier]);

        $accessToken = new AccessToken();
        $accessToken->setClient($clientEntity);
        if ($userIdentifier !== null && $userIdentifier !== '') {
            $accessToken->setUserIdentifier($userIdentifier);
        }
        $accessToken->setExpiryDateTime(\DateTimeImmutable::createFromMutable((new \DateTime())->add(new \DateInterval('PT6H'))));

        foreach ($scopes as $scope) {
            $accessToken->addScope($scope);
        }

        return $accessToken;
    }

    public function persistNewAccessToken(AccessTokenEntityInterface $accessTokenEntity): void
    {
        $this->insert([
            'identifier' => $accessTokenEntity->getIdentifier(),
            'expires_at' => $accessTokenEntity->getExpiryDateTime()->getTimestamp(),
            'user' => (string)$accessTokenEntity->getUserIdentifier(),
            'scopes' => ScopeUtility::toString(...$accessTokenEntity->getScopes()),
            'client' => $accessTokenEntity->getClient()->getIdentifier(),
        ]);
    }

    public function revokeAccessToken(string $tokenId): void
    {
        $this->revoke($tokenId);
    }

    public function isAccessTokenRevoked(string $tokenId): bool
    {
        return $this->isRevoked($tokenId);
    }

    /**
     * Checks if the latest valid token of the user covers all given scopes.
     *
     * @param string[] $scopes
     */
    public function hasValidAccessToken(string $userId, string $clientId, array $scopes): bool
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $tokenScopes = $queryBuilder
            ->select('scopes')
            ->from(self::TABLE)
            ->where(
                $queryBuilder->expr()->eq('user', $queryBuilder->createNamedParameter($userId)),
                $queryBuilder->expr()->eq('client', $queryBuilder->createNamedParameter($clientId)),
                $queryBuilder->expr()->eq('revoked', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
            )
            ->orderBy('expires_at', 'DESC')
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchOne();

        return $tokenScopes !== false && array_diff($scopes, GeneralUtility::trimExplode(',', (string)$tokenScopes)) === [];
    }
}
