<?php

declare(strict_types=1);

namespace R3H6\Oauth2Server\Tests\Functional\Hook;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use R3H6\Oauth2Server\Hook\AllowedScopesItemsProcFunc;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/***
 *
 * This file is part of the "OAuth2 Server" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 ***/

final class AllowedScopesItemsProcFuncTest extends FunctionalTestCase
{
    private const SETTINGS_SCOPES = ['settings' => 'settings', 'settings_read' => 'settings_read: Read access'];
    private const CONFIG_SCOPES = ['config' => 'config', 'config_read' => 'config_read: Read access'];

    protected array $testExtensionsToLoad = [
        'typo3conf/ext/oauth2_server',
    ];

    protected array $pathsToLinkInTestInstance = [
        'typo3conf/ext/oauth2_server/Tests/Fixtures/config/scope_sites' => 'typo3conf/sites',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../../Fixtures/Database/scopeSites.csv');
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->create('default');
    }

    /**
     * @return iterable<string, array{int, array<string, string>}>
     */
    public static function sitesAndExpectedScopes(): iterable
    {
        yield 'scopes in site settings' => [1, self::SETTINGS_SCOPES];
        yield 'scopes in site configuration' => [2, self::CONFIG_SCOPES];
        yield 'site settings win over site configuration' => [3, self::SETTINGS_SCOPES];
        yield 'default items without any scopes' => [4, ['default' => 'Default']];
    }

    /**
     * @param array<string, string> $expectedLabelsByIdentifier
     */
    #[Test]
    #[DataProvider('sitesAndExpectedScopes')]
    public function addItemsOffersScopesOfSite(int $pid, array $expectedLabelsByIdentifier): void
    {
        $configuration = ['row' => ['pid' => $pid], 'items' => [['Default', 'default']]];

        (new AllowedScopesItemsProcFunc())->addItems($configuration);

        // TYPO3 v13 does not keep the order of lists in site settings
        self::assertEquals($expectedLabelsByIdentifier, array_column($configuration['items'], 0, 1));
    }
}
