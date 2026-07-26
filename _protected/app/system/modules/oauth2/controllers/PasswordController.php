<?php
/**
 * OAuth2 Password Recovery API Controller
 *
 * Public endpoints for password reset flow (no auth required).
 *
 * @package PH7 / OAuth2 / Controller
 */

namespace PH7;

use PDO;
use PH7\Framework\Mail\Mail;
use PH7\Framework\Mvc\Model\DbConfig;
use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\Framework\Util\Various;
use PH7\JustHttp\StatusCode;

class PasswordController extends MainController
{
    private const RESET_TOKEN_LENGTH = 40;

    /**
     * POST /oauth2/forgot-password
     */
    public function forgot(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => 'error', 'message' => 'POST required'], StatusCode::METHOD_NOT_ALLOWED);
            return;
        }

        $aData = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $sEmail = trim((string) ($aData['email'] ?? ''));

        if ($sEmail === '' || !filter_var($sEmail, FILTER_VALIDATE_EMAIL)) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Valid email is required'], StatusCode::BAD_REQUEST);
            return;
        }

        $oUserModel = new UserCoreModel;
        $iProfileId = $oUserModel->getId($sEmail);

        if ($iProfileId) {
            $sToken = Various::genRnd(null, self::RESET_TOKEN_LENGTH);
            $oUserModel->setNewHashValidation($iProfileId, $sToken, DbTableName::MEMBER);
            (new UserCore)->clearReadProfileCache($iProfileId, DbTableName::MEMBER);

            $oProfile = $oUserModel->readProfile($iProfileId);
            $sSiteName = (string) DbConfig::getSetting('name', 'ddSeekYou');
            $sResetUrl = PH7_URL_ROOT . 'forgot-password?token=' . $sToken . '&email=' . urlencode($sEmail);

            $sBody = '<p>Bonjour ' . htmlspecialchars($oProfile->username, ENT_QUOTES) . ',</p>' .
                '<p>Vous avez demandé à réinitialiser votre mot de passe sur <strong>' . htmlspecialchars($sSiteName, ENT_QUOTES) . '</strong>.</p>' .
                '<p>Cliquez sur le lien ci-dessous pour choisir un nouveau mot de passe :</p>' .
                '<p><a href="' . $sResetUrl . '">' . $sResetUrl . '</a></p>' .
                '<p>Si vous n\'avez pas fait cette demande, ignorez cet email.</p>';

            (new Mail)->send(
                [
                    'to' => $sEmail,
                    'subject' => 'Réinitialisation de mot de passe - ' . $sSiteName,
                ],
                $sBody
            );
        }

        // Always return success to prevent email enumeration
        $this->jsonResponse([
            'status' => 'success',
            'message' => 'If an account with that email exists, a password reset link has been sent.',
        ]);
    }

    /**
     * POST /oauth2/reset-password
     */
    public function reset(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => 'error', 'message' => 'POST required'], StatusCode::METHOD_NOT_ALLOWED);
            return;
        }

        $aData = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $sToken = trim((string) ($aData['token'] ?? ''));
        $sEmail = trim((string) ($aData['email'] ?? ''));
        $sNewPassword = (string) ($aData['new_password'] ?? '');

        if ($sToken === '' || $sEmail === '' || $sNewPassword === '') {
            $this->jsonResponse(['status' => 'error', 'message' => 'token, email, and new_password are required'], StatusCode::BAD_REQUEST);
            return;
        }

        if (mb_strlen($sNewPassword) < 6) {
            $this->jsonResponse(['status' => 'error', 'message' => 'New password must be at least 6 characters'], StatusCode::BAD_REQUEST);
            return;
        }

        // Verify token against hashValidation
        $rStmt = Db::getInstance()->prepare(
            'SELECT profileId FROM' . Db::prefix(DbTableName::MEMBER) .
            ' WHERE email = :email AND hashValidation = :token AND active = 1 LIMIT 1'
        );
        $rStmt->bindValue(':email', $sEmail, PDO::PARAM_STR);
        $rStmt->bindValue(':token', $sToken, PDO::PARAM_STR);
        $rStmt->execute();
        $iProfileId = (int) $rStmt->fetchColumn();
        Db::free($rStmt);

        if ($iProfileId <= 0) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Invalid or expired reset token'], StatusCode::BAD_REQUEST);
            return;
        }

        // Update password
        $sNewHash = password_hash($sNewPassword, PASSWORD_BCRYPT);
        $rUpdate = Db::getInstance()->prepare(
            'UPDATE' . Db::prefix(DbTableName::MEMBER) .
            ' SET password = :password, hashValidation = :newHash WHERE profileId = :id LIMIT 1'
        );
        $rUpdate->bindValue(':password', $sNewHash, PDO::PARAM_STR);
        $rUpdate->bindValue(':newHash', bin2hex(random_bytes(20)), PDO::PARAM_STR);
        $rUpdate->bindValue(':id', $iProfileId, PDO::PARAM_INT);
        $bUpdated = $rUpdate->execute();
        Db::free($rUpdate);

        if ($bUpdated) {
            $this->jsonResponse(['status' => 'success', 'message' => 'Password has been reset successfully']);
        } else {
            $this->jsonResponse(['status' => 'error', 'message' => 'Failed to reset password'], StatusCode::INTERNAL_SERVER_ERROR);
        }
    }
}
