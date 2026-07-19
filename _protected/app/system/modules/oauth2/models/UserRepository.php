<?php
/**
 * OAuth2 User Repository
 *
 * @package PH7 / OAuth2 / Models
 */

declare(strict_types=1);

namespace PH7\OAuth2\Models;

use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\UserEntityInterface;
use League\OAuth2\Server\Repositories\UserRepositoryInterface;
use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\Framework\Security\Security;
use PH7\OAuth2\Entity\User;

class UserRepository implements UserRepositoryInterface
{
    public function getUserEntityByUserCredentials(
        string $username,
        string $password,
        string $grantType,
        ClientEntityInterface $clientEntity
    ): ?UserEntityInterface {
        $sSql = 'SELECT profileId, email, username, password
                 FROM ' . Db::prefix('members') . '
                 WHERE (email = :credential OR username = :credential) AND userStatus = :status';

        $rStmt = Db::getInstance()->prepare($sSql);
        $rStmt->bindParam(':credential', $username, \PDO::PARAM_STR);
        $rStmt->bindValue(':status', 1, \PDO::PARAM_INT);
        $rStmt->execute();
        $aRow = $rStmt->fetch(\PDO::FETCH_ASSOC);
        Db::free($rStmt);

        if (!$aRow) {
            return null;
        }

        if (!Security::checkPwd($password, $aRow['password'])) {
            return null;
        }

        $oUser = new User();
        $oUser->setIdentifier((string) $aRow['profileId']);
        $oUser->setProfileId((int) $aRow['profileId']);
        $oUser->setEmail($aRow['email']);
        $oUser->setUsername($aRow['username']);

        return $oUser;
    }
}
