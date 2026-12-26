<?php

declare(strict_types=1);

namespace R3H6\Oauth2Server\Domain\Repository;

use League\OAuth2\Server\Entities\RefreshTokenEntityInterface;
use League\OAuth2\Server\Repositories\RefreshTokenRepositoryInterface;
use R3H6\Oauth2Server\Domain\Model\RefreshToken;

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

class RefreshTokenRepository extends AbstractTokenRepository implements RefreshTokenRepositoryInterface
{
    protected const TABLE = 'tx_oauth2server_domain_model_refreshtoken';

    public function getNewRefreshToken(): RefreshTokenEntityInterface
    {
        $this->logger->debug('Get new refresh token');

        return new RefreshToken();
    }

    public function persistNewRefreshToken(RefreshTokenEntityInterface $refreshTokenEntity): void
    {
        $this->insert([
            'identifier' => $refreshTokenEntity->getIdentifier(),
            'expires_at' => $refreshTokenEntity->getExpiryDateTime()->getTimestamp(),
            'access_token' => $refreshTokenEntity->getAccessToken()->getIdentifier(),
        ]);
    }

    public function revokeRefreshToken(string $tokenId): void
    {
        $this->revoke($tokenId);
    }

    public function isRefreshTokenRevoked(string $tokenId): bool
    {
        return $this->isRevoked($tokenId);
    }
}
