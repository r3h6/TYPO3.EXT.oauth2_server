<?php

declare(strict_types=1);

namespace R3H6\Oauth2Server\Service;

use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Exception as JwtException;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Signer\Rsa\Sha256;
use Lcobucci\JWT\Token\Parser;
use Lcobucci\JWT\UnencryptedToken;
use Lcobucci\JWT\Validation\Constraint\SignedWith;
use Lcobucci\JWT\Validation\Validator;
use League\OAuth2\Server\CryptKey;
use League\OAuth2\Server\CryptTrait;
use R3H6\Oauth2Server\Configuration\Configuration;
use R3H6\Oauth2Server\Domain\Oauth\TokenTypes;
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

class TokenService
{
    use CryptTrait;

    public function __construct(private readonly Configuration $configuration)
    {
        $this->encryptionKey = $GLOBALS['TYPO3_CONF_VARS']['SYS']['encryptionKey'];
    }

    public function getTokenType(string $token): TokenTypes
    {
        $jwtRegex = '#^[A-Za-z0-9-_=]+\.[A-Za-z0-9-_=]+(\.[A-Za-z0-9-_.+/=]+)?$#';
        if (preg_match($jwtRegex, $token)) {
            return TokenTypes::ACCESS_TOKEN;
        }
        return TokenTypes::REFRESH_TOKEN;
    }

    public function decodeAccessToken(string $token): ?UnencryptedToken
    {
        if (empty($token)) {
            return null;
        }
        try {
            $jwt = (new Parser(new JoseEncoder()))->parse($token);
        } catch (JwtException) {
            return null;
        }
        if (!$jwt instanceof UnencryptedToken || !$this->isSignatureValid($jwt)) {
            return null;
        }
        return $jwt;
    }

    private function isSignatureValid(UnencryptedToken $token): bool
    {
        $publicKey = $this->configuration->getPublicKey();
        $key = new CryptKey(GeneralUtility::getFileAbsFileName($publicKey) ?: $publicKey, null, false);
        $keyContents = $key->getKeyContents();
        if ($keyContents === '') {
            throw new \RuntimeException('Public key is empty', 1766188802);
        }
        return (new Validator())->validate($token, new SignedWith(new Sha256(), InMemory::plainText($keyContents)));
    }

    public function decodeRefreshToken(string $token): ?\stdClass
    {
        try {
            $decodedToken = json_decode($this->decrypt($token), false, 512, JSON_THROW_ON_ERROR);
        } catch (\InvalidArgumentException|\JsonException) {
            return null;
        }
        // Authorization codes are encrypted with the same key.
        return $decodedToken instanceof \stdClass && isset($decodedToken->refresh_token_id) ? $decodedToken : null;
    }
}
