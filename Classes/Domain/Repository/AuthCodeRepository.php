<?php

declare(strict_types=1);

namespace R3H6\Oauth2Server\Domain\Repository;

use League\OAuth2\Server\Entities\AuthCodeEntityInterface;
use League\OAuth2\Server\Repositories\AuthCodeRepositoryInterface;
use R3H6\Oauth2Server\Domain\Model\AuthCode;
use R3H6\Oauth2Server\Utility\ScopeUtility;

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

class AuthCodeRepository extends AbstractTokenRepository implements AuthCodeRepositoryInterface
{
    protected const TABLE = 'tx_oauth2server_domain_model_authcode';

    public function getNewAuthCode(): AuthCodeEntityInterface
    {
        $this->logger->debug('Get new auth code');

        return new AuthCode();
    }

    public function persistNewAuthCode(AuthCodeEntityInterface $authCodeEntity): void
    {
        $this->insert([
            'identifier' => $authCodeEntity->getIdentifier(),
            'expires_at' => $authCodeEntity->getExpiryDateTime()->getTimestamp(),
            'user' => (string)$authCodeEntity->getUserIdentifier(),
            'scopes' => ScopeUtility::toString(...$authCodeEntity->getScopes()),
            'client' => $authCodeEntity->getClient()->getIdentifier(),
        ]);
    }

    public function revokeAuthCode(string $codeId): void
    {
        $this->revoke($codeId);
    }

    public function isAuthCodeRevoked(string $codeId): bool
    {
        return $this->isRevoked($codeId);
    }
}
