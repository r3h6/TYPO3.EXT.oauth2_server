<?php

declare(strict_types=1);

namespace R3H6\Oauth2Server\Controller;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use R3H6\Oauth2Server\Domain\Factory\AuthorizationServerMetadataFactory;
use TYPO3\CMS\Core\Http\JsonResponse;

/***
 *
 * This file is part of the "OAuth2 Server" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 ***/

class MetadataController
{
    public function __construct(
        private readonly AuthorizationServerMetadataFactory $metadataFactory,
    ) {}

    public function showMetadata(ServerRequestInterface $request): ResponseInterface
    {
        $issuer = (string)$request->getUri()->withUserInfo('')->withPath('')->withQuery('')->withFragment('');
        return new JsonResponse($this->metadataFactory->create($issuer));
    }
}
