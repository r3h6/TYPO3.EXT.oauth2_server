<?php

declare(strict_types=1);

namespace R3H6\Oauth2Server\Tests\Unit\Routing;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use R3H6\Oauth2Server\Configuration\Configuration;
use R3H6\Oauth2Server\Routing\AuthorizationRouter;
use R3H6\Oauth2Server\Routing\ResourceRouter;
use R3H6\Oauth2Server\Routing\RouterFactory;
use TYPO3\CMS\Core\EventDispatcher\NoopEventDispatcher;
use TYPO3\CMS\Core\Http\ServerRequest;

/***
 *
 * This file is part of the "OAuth2 Server" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 ***/

final class RouterFactoryTest extends TestCase
{
    /**
     * @return array<string, array{string, class-string}>
     */
    public static function paths(): array
    {
        return [
            'authorization server' => ['/oauth2/token', AuthorizationRouter::class],
            'metadata' => ['/.well-known/oauth-authorization-server', AuthorizationRouter::class],
            'other well-known path' => ['/.well-known/openid-configuration', ResourceRouter::class],
            'resource' => ['/api', ResourceRouter::class],
            'resource starting like the prefix' => ['/oauth2-clients', ResourceRouter::class],
        ];
    }

    /**
     * @param class-string $expectedRouter
     */
    #[Test]
    #[DataProvider('paths')]
    public function routerDependsOnPathPrefix(string $path, string $expectedRouter): void
    {
        $subject = new RouterFactory(new Configuration(), new NoopEventDispatcher());

        self::assertInstanceOf($expectedRouter, $subject->fromRequest(new ServerRequest('https://localhost' . $path)));
    }
}
