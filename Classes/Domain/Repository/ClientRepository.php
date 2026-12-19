<?php

declare(strict_types=1);

namespace R3H6\Oauth2Server\Domain\Repository;

use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Repositories\ClientRepositoryInterface;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use R3H6\Oauth2Server\Domain\Model\Client;
use TYPO3\CMS\Core\Crypto\PasswordHashing\PasswordHashFactory;
use TYPO3\CMS\Core\Database\ConnectionPool;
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

class ClientRepository implements ClientRepositoryInterface, LoggerAwareInterface
{
    use LoggerAwareTrait;

    private const TABLE = 'tx_oauth2server_domain_model_client';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly PasswordHashFactory $passwordHashFactory,
    ) {}

    public function findByIdentifier(string $identifier): ?Client
    {
        if ($identifier === '') {
            return null;
        }
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $row = $queryBuilder
            ->select('*')
            ->from(self::TABLE)
            ->where($queryBuilder->expr()->eq('identifier', $queryBuilder->createNamedParameter($identifier)))
            ->executeQuery()
            ->fetchAssociative();
        if ($row === false) {
            return null;
        }

        $client = new Client();
        $client->setIdentifier($identifier);
        $client->setName((string)$row['name']);
        $client->setSecret((string)$row['secret']);
        $client->setGrantType((string)$row['grant_type']);
        $client->setRedirectUri((string)$row['redirect_uri']);
        $client->setConfidential((bool)$row['is_confidential']);
        $client->setSkipConsent((bool)$row['skip_consent']);
        $client->setAllowedScopes((string)$row['allowed_scopes']);
        return $client;
    }

    public function getClientEntity(string $clientIdentifier): ClientEntityInterface
    {
        $this->logger->debug('Get client', ['identifier' => $clientIdentifier]);
        $client = $this->findByIdentifier($clientIdentifier);
        if ($client === null) {
            throw new \RuntimeException('Client not found', 1729193167384);
        }
        return $client;
    }

    public function validateClient(string $clientIdentifier, ?string $clientSecret, ?string $grantType): bool
    {
        $this->logger->debug('Validate client', ['identifier' => $clientIdentifier, 'grantType' => $grantType]);
        $client = $this->findByIdentifier($clientIdentifier);

        if ($client === null) {
            $this->logger->debug('No client found', ['identifier' => $clientIdentifier]);
            return false;
        }
        if ($grantType !== null && GeneralUtility::inList((string)$client->getGrantType(), (string)$grantType) === false) {
            $this->logger->debug('Grant type not allowed by client', ['identifier' => $clientIdentifier, 'grantType' => $grantType]);
            return false;
        }

        $hashInstance = $this->passwordHashFactory->getDefaultHashInstance('FE');
        $isValid = $hashInstance->checkPassword((string)$clientSecret, (string)$client->getSecret());
        $this->logger->debug('Client validation', ['identifier' => $clientIdentifier, 'isValid' => $isValid]);
        return $isValid;
    }
}
