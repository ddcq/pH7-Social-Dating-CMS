<?php
/**
 * OAuth2 Refresh Token Repository
 *
 * @package PH7 / OAuth2 / Models
 */

declare(strict_types=1);

namespace PH7\OAuth2\Models;

use League\OAuth2\Server\Entities\RefreshTokenEntityInterface;
use League\OAuth2\Server\Repositories\RefreshTokenRepositoryInterface;
use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\OAuth2\Entity\RefreshToken;

class RefreshTokenRepository implements RefreshTokenRepositoryInterface
{
    public function getNewRefreshToken(): ?RefreshTokenEntityInterface
    {
        return new RefreshToken();
    }

    public function persistNewRefreshToken(RefreshTokenEntityInterface $refreshTokenEntity): void
    {
        $sTokenId = $refreshTokenEntity->getIdentifier();
        $sAccessTokenId = $refreshTokenEntity->getAccessToken()->getIdentifier();
        $sClientId = $refreshTokenEntity->getAccessToken()->getClient()->getIdentifier();
        $sExpiresAt = $refreshTokenEntity->getExpiryDateTime()->format('Y-m-d H:i:s');

        $sSql = 'INSERT INTO ' . Db::prefix('oauth2_refresh_tokens') . '
                 (token_id, access_token_id, client_id, user_id, expires_at)
                 VALUES (:token_id, :access_token_id, :client_id, :user_id, :expires_at)';

        $rStmt = Db::getInstance()->prepare($sSql);
        $rStmt->bindParam(':token_id', $sTokenId, \PDO::PARAM_STR);
        $rStmt->bindParam(':access_token_id', $sAccessTokenId, \PDO::PARAM_STR);
        $rStmt->bindParam(':client_id', $sClientId, \PDO::PARAM_STR);
        $rStmt->bindValue(':user_id', $refreshTokenEntity->getAccessToken()->getUserIdentifier(), \PDO::PARAM_INT);
        $rStmt->bindParam(':expires_at', $sExpiresAt, \PDO::PARAM_STR);
        $rStmt->execute();
        Db::free($rStmt);
    }

    public function revokeRefreshToken(string $tokenId): void
    {
        $sSql = 'UPDATE ' . Db::prefix('oauth2_refresh_tokens') . '
                 SET is_revoked = 1
                 WHERE token_id = :token_id';

        $rStmt = Db::getInstance()->prepare($sSql);
        $rStmt->bindParam(':token_id', $tokenId, \PDO::PARAM_STR);
        $rStmt->execute();
        Db::free($rStmt);
    }

    public function isRefreshTokenRevoked(string $tokenId): bool
    {
        $sSql = 'SELECT is_revoked
                 FROM ' . Db::prefix('oauth2_refresh_tokens') . '
                 WHERE token_id = :token_id';

        $rStmt = Db::getInstance()->prepare($sSql);
        $rStmt->bindParam(':token_id', $tokenId, \PDO::PARAM_STR);
        $rStmt->execute();
        $aRow = $rStmt->fetch(\PDO::FETCH_ASSOC);
        Db::free($rStmt);

        return $aRow ? (bool) $aRow['is_revoked'] : true;
    }
}
