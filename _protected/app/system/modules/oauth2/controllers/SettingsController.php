<?php
/**
 * OAuth2 User Settings API Controller
 *
 * Session-based user settings endpoints (password, email, privacy, notifications, delete).
 *
 * @package PH7 / OAuth2 / Controller
 */

namespace PH7;

use PDO;
use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\JustHttp\StatusCode;

class SettingsController extends MainController
{
    /**
     * PUT /oauth2/user/settings/password
     */
    public function password(): void
    {
        if (!UserCore::auth()) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Not authenticated'], StatusCode::UNAUTHORIZED);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            $this->jsonResponse(['status' => 'error', 'message' => 'PUT required'], StatusCode::METHOD_NOT_ALLOWED);
            return;
        }

        $aData = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $iProfileId = (int) $this->session->get('member_id');
        $sCurrentPassword = (string) ($aData['current_password'] ?? '');
        $sNewPassword = (string) ($aData['new_password'] ?? '');

        if ($sCurrentPassword === '' || $sNewPassword === '') {
            $this->jsonResponse(['status' => 'error', 'message' => 'current_password and new_password are required'], StatusCode::BAD_REQUEST);
            return;
        }

        if (mb_strlen($sNewPassword) < 6) {
            $this->jsonResponse(['status' => 'error', 'message' => 'New password must be at least 6 characters'], StatusCode::BAD_REQUEST);
            return;
        }

        $rStmt = Db::getInstance()->prepare(
            'SELECT password FROM' . Db::prefix(DbTableName::MEMBER) . 'WHERE profileId = :id LIMIT 1'
        );
        $rStmt->bindValue(':id', $iProfileId, PDO::PARAM_INT);
        $rStmt->execute();
        $sStoredHash = $rStmt->fetchColumn();
        Db::free($rStmt);

        if (!password_verify($sCurrentPassword, $sStoredHash) && $sStoredHash !== sha1($sCurrentPassword)) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Current password is incorrect'], StatusCode::FORBIDDEN);
            return;
        }

        $sNewHash = password_hash($sNewPassword, PASSWORD_BCRYPT);
        $rUpdate = Db::getInstance()->prepare(
            'UPDATE' . Db::prefix(DbTableName::MEMBER) . 'SET password = :password WHERE profileId = :id LIMIT 1'
        );
        $rUpdate->bindValue(':password', $sNewHash, PDO::PARAM_STR);
        $rUpdate->bindValue(':id', $iProfileId, PDO::PARAM_INT);
        $bUpdated = $rUpdate->execute();
        Db::free($rUpdate);

        if ($bUpdated) {
            $this->jsonResponse(['status' => 'success', 'message' => 'Password updated successfully']);
        } else {
            $this->jsonResponse(['status' => 'error', 'message' => 'Failed to update password'], StatusCode::INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * PUT /oauth2/user/settings/email
     */
    public function email(): void
    {
        if (!UserCore::auth()) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Not authenticated'], StatusCode::UNAUTHORIZED);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            $this->jsonResponse(['status' => 'error', 'message' => 'PUT required'], StatusCode::METHOD_NOT_ALLOWED);
            return;
        }

        $aData = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $iProfileId = (int) $this->session->get('member_id');
        $sCurrentPassword = (string) ($aData['current_password'] ?? '');
        $sNewEmail = trim((string) ($aData['new_email'] ?? ''));

        if ($sCurrentPassword === '' || $sNewEmail === '') {
            $this->jsonResponse(['status' => 'error', 'message' => 'current_password and new_email are required'], StatusCode::BAD_REQUEST);
            return;
        }

        if (!filter_var($sNewEmail, FILTER_VALIDATE_EMAIL)) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Invalid email format'], StatusCode::BAD_REQUEST);
            return;
        }

        $rStmt = Db::getInstance()->prepare(
            'SELECT password FROM' . Db::prefix(DbTableName::MEMBER) . 'WHERE profileId = :id LIMIT 1'
        );
        $rStmt->bindValue(':id', $iProfileId, PDO::PARAM_INT);
        $rStmt->execute();
        $sStoredHash = $rStmt->fetchColumn();
        Db::free($rStmt);

        if (!password_verify($sCurrentPassword, $sStoredHash) && $sStoredHash !== sha1($sCurrentPassword)) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Current password is incorrect'], StatusCode::FORBIDDEN);
            return;
        }

        $rUpdate = Db::getInstance()->prepare(
            'UPDATE' . Db::prefix(DbTableName::MEMBER) . 'SET email = :email WHERE profileId = :id LIMIT 1'
        );
        $rUpdate->bindValue(':email', $sNewEmail, PDO::PARAM_STR);
        $rUpdate->bindValue(':id', $iProfileId, PDO::PARAM_INT);
        $bUpdated = $rUpdate->execute();
        Db::free($rUpdate);

        if ($bUpdated) {
            $this->jsonResponse(['status' => 'success', 'message' => 'Email updated successfully']);
        } else {
            $this->jsonResponse(['status' => 'error', 'message' => 'Failed to update email'], StatusCode::INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * GET /oauth2/user/settings/privacy
     */
    public function getprivacy(): void
    {
        if (!UserCore::auth()) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Not authenticated'], StatusCode::UNAUTHORIZED);
            return;
        }

        $iProfileId = (int) $this->session->get('member_id');

        $rStmt = Db::getInstance()->prepare(
            'SELECT privacyProfile, searchProfile, userSaveViews FROM' .
            Db::prefix(DbTableName::MEMBER_PRIVACY) . 'WHERE profileId = :id LIMIT 1'
        );
        $rStmt->bindValue(':id', $iProfileId, PDO::PARAM_INT);
        $rStmt->execute();
        $oPrivacy = $rStmt->fetch(PDO::FETCH_OBJ);
        Db::free($rStmt);

        $this->jsonResponse([
            'status' => 'success',
            'privacy' => [
                'privacyProfile' => $oPrivacy->privacyProfile ?? 'all',
                'searchProfile' => $oPrivacy->searchProfile ?? 'yes',
                'userSaveViews' => $oPrivacy->userSaveViews ?? 'yes',
            ],
        ]);
    }

    /**
     * PUT /oauth2/user/settings/privacy
     */
    public function updateprivacy(): void
    {
        if (!UserCore::auth()) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Not authenticated'], StatusCode::UNAUTHORIZED);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            $this->jsonResponse(['status' => 'error', 'message' => 'PUT required'], StatusCode::METHOD_NOT_ALLOWED);
            return;
        }

        $aData = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $iProfileId = (int) $this->session->get('member_id');

        $aAllowedProfile = ['all', 'only_members', 'only_me'];
        $aAllowedYesNo = ['yes', 'no'];

        $sPrivacyProfile = (string) ($aData['privacyProfile'] ?? 'all');
        $sSearchProfile = (string) ($aData['searchProfile'] ?? 'yes');
        $sUserSaveViews = (string) ($aData['userSaveViews'] ?? 'yes');

        if (!in_array($sPrivacyProfile, $aAllowedProfile, true)) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Invalid privacyProfile value'], StatusCode::BAD_REQUEST);
            return;
        }
        if (!in_array($sSearchProfile, $aAllowedYesNo, true)) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Invalid searchProfile value'], StatusCode::BAD_REQUEST);
            return;
        }
        if (!in_array($sUserSaveViews, $aAllowedYesNo, true)) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Invalid userSaveViews value'], StatusCode::BAD_REQUEST);
            return;
        }

        $rUpdate = Db::getInstance()->prepare(
            'UPDATE' . Db::prefix(DbTableName::MEMBER_PRIVACY) .
            'SET privacyProfile = :privacyProfile, searchProfile = :searchProfile, userSaveViews = :userSaveViews' .
            ' WHERE profileId = :id LIMIT 1'
        );
        $rUpdate->bindValue(':privacyProfile', $sPrivacyProfile, PDO::PARAM_STR);
        $rUpdate->bindValue(':searchProfile', $sSearchProfile, PDO::PARAM_STR);
        $rUpdate->bindValue(':userSaveViews', $sUserSaveViews, PDO::PARAM_STR);
        $rUpdate->bindValue(':id', $iProfileId, PDO::PARAM_INT);
        $bUpdated = $rUpdate->execute();
        Db::free($rUpdate);

        if ($bUpdated) {
            $this->jsonResponse(['status' => 'success', 'message' => 'Privacy settings updated']);
        } else {
            $this->jsonResponse(['status' => 'error', 'message' => 'Failed to update privacy settings'], StatusCode::INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * GET /oauth2/user/settings/notifications
     */
    public function getnotifications(): void
    {
        if (!UserCore::auth()) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Not authenticated'], StatusCode::UNAUTHORIZED);
            return;
        }

        $iProfileId = (int) $this->session->get('member_id');

        $rStmt = Db::getInstance()->prepare(
            'SELECT enableNewsletters, newMsg, friendRequest FROM' .
            Db::prefix(DbTableName::MEMBER_NOTIFICATION) . 'WHERE profileId = :id LIMIT 1'
        );
        $rStmt->bindValue(':id', $iProfileId, PDO::PARAM_INT);
        $rStmt->execute();
        $oNotif = $rStmt->fetch(PDO::FETCH_OBJ);
        Db::free($rStmt);

        $this->jsonResponse([
            'status' => 'success',
            'notifications' => [
                'enableNewsletters' => (int) ($oNotif->enableNewsletters ?? 1),
                'newMsg' => (int) ($oNotif->newMsg ?? 1),
                'friendRequest' => (int) ($oNotif->friendRequest ?? 1),
            ],
        ]);
    }

    /**
     * PUT /oauth2/user/settings/notifications
     */
    public function updatenotifications(): void
    {
        if (!UserCore::auth()) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Not authenticated'], StatusCode::UNAUTHORIZED);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            $this->jsonResponse(['status' => 'error', 'message' => 'PUT required'], StatusCode::METHOD_NOT_ALLOWED);
            return;
        }

        $aData = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $iProfileId = (int) $this->session->get('member_id');

        $iNewsletters = (int) ($aData['enableNewsletters'] ?? 1);
        $iNewMsg = (int) ($aData['newMsg'] ?? 1);
        $iFriendRequest = (int) ($aData['friendRequest'] ?? 1);

        $rUpdate = Db::getInstance()->prepare(
            'UPDATE' . Db::prefix(DbTableName::MEMBER_NOTIFICATION) .
            'SET enableNewsletters = :newsletters, newMsg = :newMsg, friendRequest = :friendRequest' .
            ' WHERE profileId = :id LIMIT 1'
        );
        $rUpdate->bindValue(':newsletters', $iNewsletters ? 1 : 0, PDO::PARAM_INT);
        $rUpdate->bindValue(':newMsg', $iNewMsg ? 1 : 0, PDO::PARAM_INT);
        $rUpdate->bindValue(':friendRequest', $iFriendRequest ? 1 : 0, PDO::PARAM_INT);
        $rUpdate->bindValue(':id', $iProfileId, PDO::PARAM_INT);
        $bUpdated = $rUpdate->execute();
        Db::free($rUpdate);

        if ($bUpdated) {
            $this->jsonResponse(['status' => 'success', 'message' => 'Notification settings updated']);
        } else {
            $this->jsonResponse(['status' => 'error', 'message' => 'Failed to update notification settings'], StatusCode::INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * DELETE /oauth2/user/account
     */
    public function deleteaccount(): void
    {
        if (!UserCore::auth()) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Not authenticated'], StatusCode::UNAUTHORIZED);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
            $this->jsonResponse(['status' => 'error', 'message' => 'DELETE required'], StatusCode::METHOD_NOT_ALLOWED);
            return;
        }

        $aData = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $iProfileId = (int) $this->session->get('member_id');
        $sPassword = (string) ($aData['password'] ?? '');

        if ($sPassword === '') {
            $this->jsonResponse(['status' => 'error', 'message' => 'password is required to delete account'], StatusCode::BAD_REQUEST);
            return;
        }

        $rStmt = Db::getInstance()->prepare(
            'SELECT password FROM' . Db::prefix(DbTableName::MEMBER) . 'WHERE profileId = :id LIMIT 1'
        );
        $rStmt->bindValue(':id', $iProfileId, PDO::PARAM_INT);
        $rStmt->execute();
        $sStoredHash = $rStmt->fetchColumn();
        Db::free($rStmt);

        if (!password_verify($sPassword, $sStoredHash) && $sStoredHash !== sha1($sPassword)) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Incorrect password'], StatusCode::FORBIDDEN);
            return;
        }

        $rUpdate = Db::getInstance()->prepare(
            'UPDATE' . Db::prefix(DbTableName::MEMBER) . 'SET active = 0 WHERE profileId = :id LIMIT 1'
        );
        $rUpdate->bindValue(':id', $iProfileId, PDO::PARAM_INT);
        $bUpdated = $rUpdate->execute();
        Db::free($rUpdate);

        if ($bUpdated) {
            $this->session->destroy();
            $this->jsonResponse(['status' => 'success', 'message' => 'Account deleted successfully']);
        } else {
            $this->jsonResponse(['status' => 'error', 'message' => 'Failed to delete account'], StatusCode::INTERNAL_SERVER_ERROR);
        }
    }
}
