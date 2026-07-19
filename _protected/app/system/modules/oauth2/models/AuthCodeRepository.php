<?php
/**
 * OAuth2 Auth Code Repository
 *
 * @package PH7 / OAuth2 / Models
 */

declare(strict_types=1);

namespace PH7\OAuth2\Models;

use League\OAuth2\Server\Entities\AuthCodeEntityInterface;
use League\OAuth2\Server\Repositories\AuthCodeRepositoryInterface;
use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\OAuth2\Entity\AuthCode;

class AuthCodeRepository implements AuthCodeRepositoryInterface
{
    public function getNewAuthCode(): AuthCodeEntityInterface
    {
        return new AuthCode();
    }

    public function persistNewAuthCode(AuthCodeEntityInterface $authCodeEntity): void
    {
        $sScopes = $this->getScopesQuery($authCodeEntity->getScopes());

        $sSql = 'INSERT INTO ' . Db::prefix('oauth2_auth_codes') . '
                 (code_id, client_id, user_id, redirect_uri, expires_at, scopes)
                 VALUES (:code_id, :client_id, :user_id, :redirect_uri, :expires_at, :scopes)';

        $rStmt = Db::getInstance()->prepare($sSql);
        $rStmt->bindParam(':code_id', $authCodeEntity->getIdentifier(), \PDO::PARAM_STR);
        $rStmt->bindParam(':client_id', $authCodeEntity->getClient()->getIdentifier(), \PDO::PARAM_STR);
        $rStmt->bindValue(':user_id', $authCodeEntity->getUserIdentifier(), \PDO::PARAM_INT);
        $rStmt->bindParam(':redirect_uri', $authCodeEntity->getRedirectUri(), \PDO::PARAM_STR);
        $rStmt->bindParam(':expires_at', $authCodeEntity->getExpiryDateTime()->format('Y-m-d H:i:s'), \PDO::PARAM_STR);
        $rStmt->bindParam(':scopes', $sScopes, \PDO::PARAM_STR);
        $rStmt->execute();
        Db::free($rStmt);
    }

    public function revokeAuthCode(string $codeId): void
    {
        $sSql = 'UPDATE ' . Db::prefix('oauth2_auth_codes') . '
                 SET is_revoked = 1
                 WHERE code_id = :code_id';

        $rStmt = Db::getInstance()->prepare($sSql);
        $rStmt->bindParam(':code_id', $codeId, \PDO::PARAM_STR);
        $rStmt->execute();
        Db::free($rStmt);
    }

    public function isAuthCodeRevoked(string $codeId): bool
    {
        $sSql = 'SELECT is_revoked
                 FROM ' . Db::prefix('oauth2_auth_codes') . '
                 WHERE code_id = :code_id';

        $rStmt = Db::getInstance()->prepare($sSql);
        $rStmt->bindParam(':code_id', $codeId, \PDO::PARAM_STR);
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
