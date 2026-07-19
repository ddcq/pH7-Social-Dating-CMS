<?php
/**
 * OAuth2 Client Repository
 *
 * @package PH7 / OAuth2 / Models
 */

declare(strict_types=1);

namespace PH7\OAuth2\Models;

use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Repositories\ClientRepositoryInterface;
use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\OAuth2\Entity\Client;

class ClientRepository implements ClientRepositoryInterface
{
    public function getClientEntity(string $clientIdentifier): ?ClientEntityInterface
    {
        $sSql = 'SELECT client_id, client_secret, client_name, redirect_uris, grant_types, scopes, is_confidential
                 FROM ' . Db::prefix('oauth2_clients') . '
                 WHERE client_id = :client_id AND is_active = 1';

        $rStmt = Db::getInstance()->prepare($sSql);
        $rStmt->bindParam(':client_id', $clientIdentifier, \PDO::PARAM_STR);
        $rStmt->execute();
        $aRow = $rStmt->fetch(\PDO::FETCH_ASSOC);
        Db::free($rStmt);

        if (!$aRow) {
            return null;
        }

        $oClient = new Client();
        $oClient->setIdentifier($aRow['client_id']);
        $oClient->setName($aRow['client_name']);
        $oClient->setRedirectUri(is_array(json_decode($aRow['redirect_uris'], true))
            ? json_decode($aRow['redirect_uris'], true)
            : [$aRow['redirect_uris']]);
        $oClient->setIsConfidential((bool) $aRow['is_confidential']);

        return $oClient;
    }

    public function validateClient(string $clientIdentifier, ?string $clientSecret, ?string $grantType): bool
    {
        $sSql = 'SELECT client_id, client_secret, grant_types
                 FROM ' . Db::prefix('oauth2_clients') . '
                 WHERE client_id = :client_id AND is_active = 1';

        $rStmt = Db::getInstance()->prepare($sSql);
        $rStmt->bindParam(':client_id', $clientIdentifier, \PDO::PARAM_STR);
        $rStmt->execute();
        $aRow = $rStmt->fetch(\PDO::FETCH_ASSOC);
        Db::free($rStmt);

        if (!$aRow) {
            return false;
        }

        // Validate grant type
        $aGrantTypes = explode(',', $aRow['grant_types']);
        if (!in_array($grantType, $aGrantTypes, true)) {
            return false;
        }

        // Validate secret for confidential clients
        if (!empty($aRow['client_secret'])) {
            if ($clientSecret === null || !password_verify($clientSecret, $aRow['client_secret'])) {
                return false;
            }
        }

        return true;
    }

    public function createClient(string $name, string $redirectUri, string $grantTypes, bool $isConfidential = false): Client
    {
        $sClientId = $this->generateClientId();
        $sClientSecret = password_hash(bin2hex(random_bytes(32)), PASSWORD_BCRYPT);

        $sSql = 'INSERT INTO ' . Db::prefix('oauth2_clients') . '
                 (client_id, client_secret, client_name, redirect_uris, grant_types, is_confidential)
                 VALUES (:client_id, :client_secret, :client_name, :redirect_uris, :grant_types, :is_confidential)';

        $rStmt = Db::getInstance()->prepare($sSql);
        $rStmt->bindParam(':client_id', $sClientId, \PDO::PARAM_STR);
        $rStmt->bindParam(':client_secret', $sClientSecret, \PDO::PARAM_STR);
        $rStmt->bindParam(':client_name', $name, \PDO::PARAM_STR);
        $rStmt->bindParam(':redirect_uris', $redirectUri, \PDO::PARAM_STR);
        $rStmt->bindParam(':grant_types', $grantTypes, \PDO::PARAM_STR);
        $rStmt->bindParam(':is_confidential', $isConfidential ? 1 : 0, \PDO::PARAM_INT);
        $rStmt->execute();
        Db::free($rStmt);

        $oClient = new Client();
        $oClient->setIdentifier($sClientId);
        $oClient->setName($name);
        $oClient->setRedirectUri([$redirectUri]);
        $oClient->setIsConfidential($isConfidential);

        return $oClient;
    }

    private function generateClientId(): string
    {
        return bin2hex(random_bytes(16));
    }
}
