<?php

declare(strict_types=1);

namespace R3H6\Oauth2Server\Tests\Unit\Configuration;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use R3H6\Oauth2Server\Configuration\Configuration;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

/***
 *
 * This file is part of the "OAuth2 Server" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 ***/

final class ConfigurationTest extends UnitTestCase
{
    public static function disablingValues(): array
    {
        return [
            'false' => [false],
            'integer zero' => [0],
            'string zero' => ['0'],
        ];
    }

    #[Test]
    #[DataProvider('disablingValues')]
    public function mergeOverridesDefaultWithDisablingValue(mixed $value): void
    {
        $configuration = new Configuration();

        $configuration->merge(['requireCodeChallengeForPublicClients' => $value]);

        self::assertFalse($configuration->getRequireCodeChallengeForPublicClients());
    }

    #[Test]
    public function mergeKeepsDefaultForEmptyString(): void
    {
        $configuration = new Configuration();
        $defaultPrivateKey = $configuration->getPrivateKey();

        $configuration->merge(['privateKey' => '']);

        self::assertSame($defaultPrivateKey, $configuration->getPrivateKey());
    }
}
