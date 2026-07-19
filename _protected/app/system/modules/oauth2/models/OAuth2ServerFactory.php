<?php
/**
 * OAuth2 Server Factory
 *
 * Sets up the League OAuth2 Server with all repositories and grants.
 *
 * @package PH7 / OAuth2 / Models
 */

declare(strict_types=1);

namespace PH7\OAuth2\Models;

use League\OAuth2\Server\AuthorizationServer;
use League\OAuth2\Server\CryptKey;
use League\OAuth2\Server\Grant\AuthCodeGrant;
use League\OAuth2\Server\Grant\ClientCredentialsGrant;
use League\OAuth2\Server\Grant\RefreshTokenGrant;
use League\OAuth2\Server\ResourceServer;

class OAuth2ServerFactory
{
    private const PRIVATE_KEY_PATH = '_protected/data/oauth2/private.key';
    private const PUBLIC_KEY_PATH = '_protected/data/oauth2/public.key';
    private const ENCRYPTION_KEY = 'ph7cms-oauth2-encryption-key-change-in-production';

    private static ?AuthorizationServer $oAuthorizationServer = null;
    private static ?ResourceServer $oResourceServer = null;

    public static function getAuthorizationServer(): AuthorizationServer
    {
        if (self::$oAuthorizationServer === null) {
            self::ensureKeysExist();

            $oServer = new AuthorizationServer(
                new ClientRepository(),
                new AccessTokenRepository(),
                new ScopeRepository(),
                self::getPrivateKey(),
                self::ENCRYPTION_KEY
            );

            // Enable Auth Code Grant with PKCE
            $oAuthCodeGrant = new AuthCodeGrant(
                new AuthCodeRepository(),
                new RefreshTokenRepository(),
                new \DateInterval('PT10M') // Auth codes expire in 10 minutes
            );
            $oAuthCodeGrant->setRefreshTokenTTL(new \DateInterval('P30D')); // Refresh tokens valid for 30 days

            $oServer->enableGrantType(
                $oAuthCodeGrant,
                new \DateInterval('PT1H') // Access tokens valid for 1 hour
            );

            // Enable Client Credentials Grant (for server-to-server)
            $oClientCredentialsGrant = new ClientCredentialsGrant();
            $oServer->enableGrantType(
                $oClientCredentialsGrant,
                new \DateInterval('PT1H')
            );

            // Enable Refresh Token Grant
            $oRefreshTokenGrant = new RefreshTokenGrant(new RefreshTokenRepository());
            $oRefreshTokenGrant->setRefreshTokenTTL(new \DateInterval('P30D'));
            $oServer->enableGrantType(
                $oRefreshTokenGrant,
                new \DateInterval('PT1H')
            );

            self::$oAuthorizationServer = $oServer;
        }

        return self::$oAuthorizationServer;
    }

    public static function getResourceServer(): ResourceServer
    {
        if (self::$oResourceServer === null) {
            self::ensureKeysExist();

            self::$oResourceServer = new ResourceServer(
                new AccessTokenRepository(),
                self::getPublicKey()
            );
        }

        return self::$oResourceServer;
    }

    private static function getPrivateKey(): CryptKey
    {
        return new CryptKey('file://' . PH7_PATH_ROOT . self::PRIVATE_KEY_PATH);
    }

    private static function getPublicKey(): CryptKey
    {
        return new CryptKey('file://' . PH7_PATH_ROOT . self::PUBLIC_KEY_PATH);
    }

    private static function ensureKeysExist(): void
    {
        $sPrivateKeyPath = PH7_PATH_ROOT . self::PRIVATE_KEY_PATH;
        $sPublicKeyPath = PH7_PATH_ROOT . self::PUBLIC_KEY_PATH;
        $sKeyDir = dirname($sPrivateKeyPath);

        if (!is_dir($sKeyDir)) {
            mkdir($sKeyDir, 0750, true);
        }

        if (!file_exists($sPrivateKeyPath) || !file_exists($sPublicKeyPath)) {
            $oConfig = [
                'private_key_bits' => 2048,
                'private_key_type' => OPENSSL_KEYTYPE_RSA,
                'config' => '',
            ];

            $oKeyPair = openssl_pkey_new($oConfig);

            if ($oKeyPair === false) {
                throw new \RuntimeException('Failed to generate OAuth2 key pair');
            }

            // Export private key
            openssl_pkey_export($oKeyPair, $sPrivateKeyContent);
            file_put_contents($sPrivateKeyPath, $sPrivateKeyContent);
            chmod($sPrivateKeyPath, 0640);

            // Export public key
            $oDetails = openssl_pkey_get_details($oKeyPair);
            file_put_contents($sPublicKeyPath, $oDetails['key']);
            chmod($sPublicKeyPath, 0644);

            openssl_pkey_free($oKeyPair);
        }
    }
}
