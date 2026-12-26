<?php

declare(strict_types=1);

namespace R3H6\Oauth2Server\Event;

use R3H6\Oauth2Server\Configuration\Configuration;

/***
 *
 * This file is part of the "OAuth2 Server" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 ***/

/**
 * Allows to change the authorization server metadata (RFC 8414) before it is published.
 */
final class ModifyAuthorizationServerMetadataEvent
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        private readonly Configuration $configuration,
        private readonly string $issuer,
        private array $metadata,
    ) {}

    public function getConfiguration(): Configuration
    {
        return $this->configuration;
    }

    public function getIssuer(): string
    {
        return $this->issuer;
    }

    /**
     * @return array<string, mixed>
     */
    public function getMetadata(): array
    {
        return $this->metadata;
    }

    /**
     * @param array<string, mixed> $metadata
     */
    public function setMetadata(array $metadata): void
    {
        $this->metadata = $metadata;
    }
}
