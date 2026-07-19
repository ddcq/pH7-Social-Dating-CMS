<?php
/**
 * OAuth2 Access Token Repository
 *
 * @package PH7 / OAuth2 / Models
 */

declare(strict_types=1);

namespace PH7\OAuth2\Models;

use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\ScopeEntityInterface;
use League\OAuth2\Server\Repositories\AccessTokenRepositoryInterface;
use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\OAuth2\Entity\AccessToken;

class AccessTokenRepository implements AccessTokenRepositoryInterface
{
    public function getNewToken(
        ClientEntityInterface $clientEntity,
        array $scopes,
        string|null $userIdentifier = null
    ): AccessTokenEntityInterface {
        $oAccessToken = new AccessToken();
        $oAccessToken->setClient($clientEntity);

        foreach ($scopes as $oScope) {
            $oAccessToken->addScope($oScope);
        }

        if ($userIdentifier !== null) {
            $oAccessToken->setUserIdentifier($userIdentifier);
        }

        return $oAccessToken;
    }

    public function persistNewAccessToken(AccessTokenEntityInterface $accessTokenEntity): void
    {
        $sQuery = $this->getScopesQuery($accessTokenEntity->getScopes());

        $sTokenId = $accessTokenEntity->getIdentifier();
        $sClientId = $accessTokenEntity->getClient()->getIdentifier();
        $sUserId = $accessTokenEntity->getUserIdentifier();
        $sExpiresAt = $accessTokenEntity->getExpiryDateTime()->format('Y-m-d H:i:s');

        $sSql = 'INSERT INTO ' . Db::prefix('oauth2_access_tokens') . '
                 (token_id, client_id, user_id, expires_at, scopes)
                 VALUES (:token_id, :client_id, :user_id, :expires_at, :scopes)';

        $rStmt = Db::getInstance()->prepare($sSql);
        $rStmt->bindParam(':token_id', $sTokenId, \PDO::PARAM_STR);
        $rStmt->bindParam(':client_id', $sClientId, \PDO::PARAM_STR);
        $rStmt->bindValue(':user_id', $sUserId, \PDO::PARAM_INT);
        $rStmt->bindParam(':expires_at', $sExpiresAt, \PDO::PARAM_STR);
        $rStmt->bindParam(':scopes', $sQuery, \PDO::PARAM_STR);
        $rStmt->execute();
        Db::free($rStmt);
    }

    public function revokeAccessToken(string $tokenId): void
    {
        $sSql = 'UPDATE ' . Db::prefix('oauth2_access_tokens') . '
                 SET is_revoked = 1
                 WHERE token_id = :token_id';

        $rStmt = Db::getInstance()->prepare($sSql);
        $rStmt->bindParam(':token_id', $tokenId, \PDO::PARAM_STR);
        $rStmt->execute();
        Db::free($rStmt);
    }

    public function isAccessTokenRevoked(string $tokenId): bool
    {
        $sSql = 'SELECT is_revoked
                 FROM ' . Db::prefix('oauth2_access_tokens') . '
                 WHERE token_id = :token_id';

        $rStmt = Db::getInstance()->prepare($sSql);
        $rStmt->bindParam(':token_id', $tokenId, \PDO::PARAM_STR);
        $rStmt->execute();
        $aRow = $rStmt->fetch(\PDO::FETCH_ASSOC);
        Db::free($rStmt);

        return $aRow ? (bool) $aRow['is_revoked'] : true;
    }

    private function getScopesQuery(array $scopes): string
    {
        $aScopeIds = [];
        foreach ($scopes as $oScope) {
            $aScopeIds[] = $oScope->getIdentifier();
        }
        return implode(',', $aScopeIds);
    }
}
