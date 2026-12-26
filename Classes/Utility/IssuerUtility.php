<?php

declare(strict_types=1);

namespace R3H6\Oauth2Server\Utility;

use Psr\Http\Message\ServerRequestInterface;

/***
 *
 * This file is part of the "OAuth2 Server" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 ***/

final class IssuerUtility
{
    /**
     * The issuer is the origin of the request, because the metadata is published at the root of the host.
     */
    public static function fromRequest(ServerRequestInterface $request): string
    {
        return (string)$request->getUri()->withUserInfo('')->withPath('')->withQuery('')->withFragment('');
    }
}
