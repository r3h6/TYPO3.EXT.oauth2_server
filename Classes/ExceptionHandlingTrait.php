<?php

declare(strict_types=1);

namespace R3H6\Oauth2Server;

use League\OAuth2\Server\Exception\OAuthServerException;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Http\Response;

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

trait ExceptionHandlingTrait
{
    protected function handleException(\Exception $exception): ResponseInterface
    {
        // @codeCoverageIgnoreStart
        if ($exception instanceof OAuthServerException) {
            // Only the implicit grant returns its parameters in the fragment, other redirect URIs never have one.
            $useFragment = str_contains((string)$exception->getRedirectUri(), '#');
            return $exception->generateHttpResponse(new Response(), $useFragment);
        }
        return (new OAuthServerException($exception->getMessage(), $exception->getCode(), 'unknown_error', 500))->generateHttpResponse(new Response());
        // @codeCoverageIgnoreEnd
    }
}
