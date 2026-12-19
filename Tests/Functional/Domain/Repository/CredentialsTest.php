<?php

declare(strict_types=1);

namespace R3H6\Oauth2Server\Tests\Functional\Domain\Repository;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use R3H6\Oauth2Server\Domain\Model\Client;
use R3H6\Oauth2Server\Domain\Repository\ClientRepository;
use R3H6\Oauth2Server\Domain\Repository\UserRepository;
use TYPO3\CMS\Core\Crypto\PasswordHashing\BcryptPasswordHash;
use TYPO3\CMS\Core\Crypto\PasswordHashing\PasswordHashFactory;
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

final class CredentialsTest extends FunctionalTestCase
{
    private const CLIENT = 'test0000-0000-0000-0000-000000000004';

    protected array $testExtensionsToLoad = ['typo3conf/ext/oauth2_server'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../../../Fixtures/Database/base.csv');
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function passwords(): array
    {
        $bcryptHash = (string)(new BcryptPasswordHash())->getHashedPassword('Password1!');
        return [
            'hash of another algorithm than the default' => [$bcryptHash, true],
            'unknown hash' => ['Password1!', false],
            'empty hash' => ['', false],
        ];
    }

    #[Test]
    #[DataProvider('passwords')]
    public function clientSecretIsCheckedWithAlgorithmOfItsHash(string $hash, bool $isValid): void
    {
        $this->getConnectionPool()
            ->getConnectionForTable('tx_oauth2server_domain_model_client')
            ->update('tx_oauth2server_domain_model_client', ['secret' => $hash], ['identifier' => self::CLIENT]);

        self::assertSame($isValid, $this->createClientRepository()->validateClient(self::CLIENT, 'Password1!', 'password'));
    }

    #[Test]
    #[DataProvider('passwords')]
    public function userPasswordIsCheckedWithAlgorithmOfItsHash(string $hash, bool $isValid): void
    {
        $this->getConnectionPool()
            ->getConnectionForTable('fe_users')
            ->update('fe_users', ['password' => $hash], ['uid' => 1]);

        $user = $this->createUserRepository()->getUserEntityByUserCredentials('kasper', 'Password1!', 'password', new Client());

        self::assertSame($isValid ? '1' : null, $user?->getIdentifier());
    }

    #[Test]
    public function unknownUserIsNotFound(): void
    {
        self::assertNull($this->createUserRepository()->getUserEntityByUserCredentials('unknown', 'Password1!', 'password', new Client()));
    }

    #[Test]
    public function unknownClientIsNotFound(): void
    {
        self::assertNull($this->createClientRepository()->getClientEntity('unknown'));
    }

    private function createClientRepository(): ClientRepository
    {
        $repository = new ClientRepository($this->get(ConnectionPool::class), new PasswordHashFactory());
        $repository->setLogger(new \Psr\Log\NullLogger());
        return $repository;
    }

    private function createUserRepository(): UserRepository
    {
        $repository = new UserRepository($this->get(ConnectionPool::class), new PasswordHashFactory());
        $repository->setLogger(new \Psr\Log\NullLogger());
        return $repository;
    }
}
