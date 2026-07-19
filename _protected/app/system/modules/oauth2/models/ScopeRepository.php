<?php
/**
 * OAuth2 Scope Repository
 *
 * @package PH7 / OAuth2 / Models
 */

declare(strict_types=1);

namespace PH7\OAuth2\Models;

use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\ScopeEntityInterface;
use League\OAuth2\Server\Repositories\ScopeRepositoryInterface;
use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\OAuth2\Entity\Scope;

class ScopeRepository implements ScopeRepositoryInterface
{
    public function getScopeEntityByIdentifier(string $identifier): ?ScopeEntityInterface
    {
        $sSql = 'SELECT scope_id, description
                 FROM ' . Db::prefix('oauth2_scopes') . '
                 WHERE scope_id = :scope_id AND is_active = 1';

        $rStmt = Db::getInstance()->prepare($sSql);
        $rStmt->bindParam(':scope_id', $identifier, \PDO::PARAM_STR);
        $rStmt->execute();
        $aRow = $rStmt->fetch(\PDO::FETCH_ASSOC);
        Db::free($rStmt);

        if (!$aRow) {
            return null;
        }

        $oScope = new Scope();
        $oScope->setIdentifier($aRow['scope_id']);
        $oScope->setDescription($aRow['description']);

        return $oScope;
    }

    public function finalizeScopes(
        array $scopes,
        string $grantType,
        ClientEntityInterface $clientEntity,
        string|null $userIdentifier = null,
        ?string $authCodeId = null
    ): array {
        return $scopes;
    }
}
