<?php
/**
 * OAuth2 User API Controller
 *
 * Provides user-related API endpoints protected by OAuth2.
 *
 * @package PH7 / OAuth2 / Controller
 */

namespace PH7;

use League\OAuth2\Server\Exception\OAuthServerException;
use PH7\JustHttp\StatusCode;
use PH7\OAuth2\Models\OAuth2ServerFactory;

class UserController extends MainController
{
    protected UserCoreModel $oUserModel;

    public function __construct()
    {
        parent::__construct();
        $this->oUserModel = new UserCoreModel;
    }

    /**
     * GET /oauth2/user/me
     * Get current authenticated user profile
     */
    public function me(): void
    {
        try {
            $sUserId = $this->validateTokenAndGetUserId();

            $oUser = $this->oUserModel->readProfile((int) $sUserId);

            if (empty($oUser->profileId)) {
                $this->jsonResponse(['status' => 'error', 'message' => 'User not found'], StatusCode::NOT_FOUND);
                return;
            }

            $this->jsonResponse([
                'profile_id' => $oUser->profileId,
                'username' => $oUser->username,
                'email' => $oUser->email,
                'first_name' => $oUser->firstName,
                'last_name' => $oUser->lastName,
                'sex' => $oUser->sex,
                'match_sex' => $oUser->matchSex,
                'avatar' => $oUser->avatar,
                'country' => $oUser->country ?? '',
                'city' => $oUser->city ?? '',
                'description' => $oUser->description ?? '',
                'join_date' => $oUser->joinDate,
                'last_activity' => $oUser->lastActivity,
            ]);
        } catch (OAuthServerException $oException) {
            $this->handleOAuthException($oException);
        }
    }

    /**
     * PUT /oauth2/user/update
     * Update current authenticated user profile
     */
    public function updateMe(): void
    {
        try {
            $oRequest = $this->createServerRequest();
            if ($oRequest->getMethod() !== 'PUT') {
                $this->jsonResponse([], StatusCode::METHOD_NOT_ALLOWED);
                return;
            }

            $sUserId = $this->validateTokenAndGetUserId();
            $aData = json_decode((string) $oRequest->getBody(), true);

            $aAllowedFields = ['firstName', 'lastName', 'description', 'sex', 'matchSex'];
            $aUpdateData = [];

            foreach ($aAllowedFields as $sField) {
                if (isset($aData[$sField])) {
                    $aUpdateData[$sField] = $aData[$sField];
                }
            }

            if (empty($aUpdateData)) {
                $this->jsonResponse(['status' => 'error', 'message' => 'No valid fields to update'], StatusCode::BAD_REQUEST);
                return;
            }

            $bUpdated = $this->oUserModel->updateProfile((int) $sUserId, $aUpdateData);

            if ($bUpdated) {
                $oUser = $this->oUserModel->readProfile((int) $sUserId);
                $this->jsonResponse(['status' => 'success', 'profile_id' => $oUser->profileId]);
            } else {
                $this->jsonResponse(['status' => 'error', 'message' => 'Failed to update profile'], StatusCode::INTERNAL_SERVER_ERROR);
            }
        } catch (OAuthServerException $oException) {
            $this->handleOAuthException($oException);
        }
    }

    /**
     * GET /oauth2/user/{id}
     * Get user profile by ID
     */
    public function user(int $iId): void
    {
        try {
            $this->validateTokenAndGetUserId();

            $oUser = $this->oUserModel->readProfile($iId);

            if (empty($oUser->profileId)) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Profile not found'], StatusCode::NOT_FOUND);
                return;
            }

            $this->jsonResponse([
                'profile_id' => $oUser->profileId,
                'username' => $oUser->username,
                'first_name' => $oUser->firstName,
                'last_name' => $oUser->lastName,
                'sex' => $oUser->sex,
                'avatar' => $oUser->avatar,
                'country' => $oUser->country ?? '',
                'city' => $oUser->city ?? '',
                'description' => $oUser->description ?? '',
                'join_date' => $oUser->joinDate,
                'last_activity' => $oUser->lastActivity,
            ]);
        } catch (OAuthServerException $oException) {
            $this->handleOAuthException($oException);
        }
    }

    /**
     * GET /oauth2/users
     * Get all users with pagination
     */
    public function users(
        string $sOrder = SearchCoreModel::LAST_ACTIVITY,
        ?int $iOffset = null,
        ?int $iLimit = null
    ): void {
        try {
            $this->validateTokenAndGetUserId();

            $oUsers = $this->oUserModel->getProfiles($sOrder, $iOffset, $iLimit);

            if (!empty($oUsers)) {
                $this->jsonResponse((array) $oUsers);
            } else {
                $this->jsonResponse(['status' => 'error', 'message' => 'No profiles found'], StatusCode::NOT_FOUND);
            }
        } catch (OAuthServerException $oException) {
            $this->handleOAuthException($oException);
        }
    }

    /**
     * POST /oauth2/user/register
     * Register a new user with minimal fields (email, username, password).
     * Creates a session so the user is logged in after registration.
     */
    public function register(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => 'error', 'message' => 'POST required'], StatusCode::METHOD_NOT_ALLOWED);
            return;
        }

        $sBody = file_get_contents('php://input');
        $aData = json_decode($sBody, true);

        if (empty($aData['email']) || empty($aData['username']) || empty($aData['password'])) {
            $this->jsonResponse(['status' => 'failed', 'msg' => 'Email, username, and password are required.'], StatusCode::BAD_REQUEST);
            return;
        }

        $sEmail = trim($aData['email']);
        $sUsername = trim($aData['username']);
        $sPassword = $aData['password'];
        $sSex = trim($aData['sex'] ?? '');
        $aMatchSex = $aData['match_sex'] ?? [];
        $sBirthDate = trim($aData['birth_date'] ?? '');
        $sIp = \PH7\Framework\Ip\Ip::get();

        // Validation
        $oValidate = new \PH7\Framework\Security\Validate\Validate;

        if (!$oValidate->email($sEmail)) {
            $this->jsonResponse(['status' => 'failed', 'msg' => 'The email format is invalid.'], StatusCode::BAD_REQUEST);
            return;
        }

        if ((new \PH7\ExistCoreModel)->email($sEmail)) {
            $this->jsonResponse(['status' => 'failed', 'msg' => 'An account with this email already exists.'], StatusCode::CONFLICT);
            return;
        }

        $iMinUsr = (int) \PH7\Framework\Mvc\Model\DbConfig::getSetting('minUsernameLength');
        $iMaxUsr = PH7_MAX_USERNAME_LENGTH;

        if (!$oValidate->username($sUsername, $iMinUsr, $iMaxUsr)) {
            $this->jsonResponse(['status' => 'failed', 'msg' => 'The username must contain ' . $iMinUsr . ' to ' . $iMaxUsr . ' characters (letters, numbers, underscores, hyphens).'], StatusCode::BAD_REQUEST);
            return;
        }

        $iMinPwd = (int) \PH7\Framework\Mvc\Model\DbConfig::getSetting('minPasswordLength');
        $iMaxPwd = (int) \PH7\Framework\Mvc\Model\DbConfig::getSetting('maxPasswordLength');

        if (!$oValidate->password($sPassword, $iMinPwd, $iMaxPwd)) {
            $this->jsonResponse(['status' => 'failed', 'msg' => 'The password must contain ' . $iMinPwd . ' to ' . $iMaxPwd . ' characters.'], StatusCode::BAD_REQUEST);
            return;
        }

        // Validate sex
        if (!\PH7\GenderTypeUserCore::isGenderValid($sSex)) {
            $this->jsonResponse(['status' => 'failed', 'msg' => 'Please select your gender (male, female, or couple).'], StatusCode::BAD_REQUEST);
            return;
        }

        // Validate match_sex
        if (!is_array($aMatchSex) || empty($aMatchSex)) {
            $this->jsonResponse(['status' => 'failed', 'msg' => 'Please select at least one gender you are looking for.'], StatusCode::BAD_REQUEST);
            return;
        }
        foreach ($aMatchSex as $sMatch) {
            if (!\PH7\GenderTypeUserCore::isGenderValid($sMatch)) {
                $this->jsonResponse(['status' => 'failed', 'msg' => 'Invalid match_sex value.'], StatusCode::BAD_REQUEST);
                return;
            }
        }

        // Validate birth_date (expects YYYY-MM-DD from frontend)
        if (empty($sBirthDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $sBirthDate)) {
            $this->jsonResponse(['status' => 'failed', 'msg' => 'Invalid birth date format. Use YYYY-MM-DD.'], StatusCode::BAD_REQUEST);
            return;
        }
        $oBirthDt = \DateTime::createFromFormat('Y-m-d', $sBirthDate);
        if (!$oBirthDt) {
            $this->jsonResponse(['status' => 'failed', 'msg' => 'Invalid birth date.'], StatusCode::BAD_REQUEST);
            return;
        }
        $iMinAge = (int) \PH7\Framework\Mvc\Model\DbConfig::getSetting('minAgeRegistration');
        $iMaxAge = (int) \PH7\Framework\Mvc\Model\DbConfig::getSetting('maxAgeRegistration');
        if (!$oValidate->birthDate($oBirthDt->format('m/d/Y'), $iMinAge, $iMaxAge)) {
            $this->jsonResponse(['status' => 'failed', 'msg' => 'You must be between ' . $iMinAge . ' and ' . $iMaxAge . ' years old.'], StatusCode::BAD_REQUEST);
            return;
        }

        // Anti-flood: skip in development mode (avoids localhost lockout)
        $bIsDev = \PH7\Framework\Config\Config::getInstance()->values['mode']['environment']
            === \PH7\Framework\Server\Environment::DEVELOPMENT_MODE;
        if (!$bIsDev) {
            $iWaitTime = (int) \PH7\Framework\Mvc\Model\DbConfig::getSetting('timeDelayUserRegistration');
            if ($iWaitTime > 0) {
                $sCurrentTime = (new \PH7\Framework\Date\CDateTime)->get()->dateTime('Y-m-d H:i:s');
                if (!$this->oUserModel->checkWaitJoin($sIp, $iWaitTime, $sCurrentTime)) {
                    $this->jsonResponse(['status' => 'failed', 'msg' => 'Please wait ' . $iWaitTime . ' minutes before registering again.'], StatusCode::TOO_MANY_REQUESTS);
                    return;
                }
            }
        }

        // Build complete user data
        $sFirstName = mb_substr($sUsername, 0, 50);
        $aUserData = [
            'email' => $sEmail,
            'username' => $sUsername,
            'password' => $sPassword,
            'first_name' => $sFirstName,
            'last_name' => '',
            'sex' => $sSex,
            'match_sex' => $aMatchSex,
            'birth_date' => $sBirthDate,
            'ip' => $sIp,
        ];

        try {
            $iProfileId = $this->oUserModel->add($aUserData);
        } catch (\Exception $oExcept) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Registration failed: ' . $oExcept->getMessage()], StatusCode::INTERNAL_SERVER_ERROR);
            return;
        }

        // Retrieve user data for session creation
        $oUserData = $this->oUserModel->readProfile($iProfileId);
        if (empty($oUserData->profileId)) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Account created but unable to retrieve profile.'], StatusCode::INTERNAL_SERVER_ERROR);
            return;
        }

        if (empty($oUserData->firstName)) {
            $oUserData->firstName = '';
        }

        // Create session (auto-login after registration)
        $oUser = new UserCore;
        $oSession = new \PH7\Framework\Session\Session;
        $oSecurity = new \PH7\Framework\Mvc\Model\Security;
        $oUser->setAuth($oUserData, $this->oUserModel, $oSession, $oSecurity);

        $this->jsonResponse([
            'status' => 'success',
            'profile_id' => (int) $oUserData->profileId,
            'username' => $oUserData->username,
            'redirect_url' => PH7_URL_ROOT . UserCore::PROFILE_PAGE_PREFIX . $oUserData->username,
        ]);
    }

    /**
     * GET /oauth2/user/profile
     * Get current authenticated user profile via session (no Bearer token needed).
     */
    public function profile(): void
    {
        if (!UserCore::auth()) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Not authenticated'], StatusCode::UNAUTHORIZED);
            return;
        }

        $oSession = new \PH7\Framework\Session\Session;
        $iProfileId = (int) $oSession->get('member_id');

        $oUser = $this->oUserModel->readProfile($iProfileId);

        if (empty($oUser->profileId)) {
            $this->jsonResponse(['status' => 'error', 'message' => 'User not found'], StatusCode::NOT_FOUND);
            return;
        }

        // Calculate age from birth date
        $iAge = 0;
        if (!empty($oUser->birthDate)) {
            $oBirth = new \DateTime($oUser->birthDate);
            $oNow = new \DateTime;
            $iAge = (int) $oBirth->diff($oNow)->y;
        }

        // Read description from members_info table
        $sDescription = '';
        $oInfo = $this->oUserModel->readProfile($iProfileId, \PH7\DbTableName::MEMBER_INFO);
        if (!empty($oInfo->profileId)) {
            $sDescription = $oInfo->description ?? '';
        }

        // Construct avatar URL
        $sAvatarUrl = $this->getAvatarUrl($oUser);

        $this->jsonResponse([
            'profile_id' => (int) $oUser->profileId,
            'username' => $oUser->username,
            'email' => $oUser->email,
            'first_name' => $oUser->firstName ?? '',
            'last_name' => $oUser->lastName ?? '',
            'sex' => $oUser->sex ?? '',
            'match_sex' => $oUser->matchSex ?? '',
            'birth_date' => $oUser->birthDate ?? '',
            'age' => $iAge,
            'avatar_url' => $sAvatarUrl,
            'country' => $oUser->country ?? '',
            'city' => $oUser->city ?? '',
            'description' => $sDescription,
            'join_date' => $oUser->joinDate ?? '',
            'last_activity' => $oUser->lastActivity ?? '',
        ]);
    }

    /**
     * PUT /oauth2/user/update-profile
     * Update current authenticated user profile via session (no Bearer token needed).
     */
    public function updateProfile(): void
    {
        if (!UserCore::auth()) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Not authenticated'], StatusCode::UNAUTHORIZED);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            $this->jsonResponse(['status' => 'error', 'message' => 'PUT required'], StatusCode::METHOD_NOT_ALLOWED);
            return;
        }

        $oSession = new \PH7\Framework\Session\Session;
        $iProfileId = (int) $oSession->get('member_id');

        $sBody = file_get_contents('php://input');
        $aData = json_decode($sBody, true);

        if (empty($aData)) {
            $this->jsonResponse(['status' => 'error', 'message' => 'No data provided'], StatusCode::BAD_REQUEST);
            return;
        }

        $aAllowed = ['firstName', 'lastName', 'description', 'sex', 'matchSex'];
        $aUpdates = 0;

        foreach ($aAllowed as $sField) {
            if (!isset($aData[$sField])) {
                continue;
            }

            $mValue = $aData[$sField];

            // Transform matchSex array to comma-separated string
            if ($sField === 'matchSex') {
                if (!is_array($mValue) || empty($mValue)) {
                    $this->jsonResponse(['status' => 'error', 'message' => 'match_sex must be a non-empty array'], StatusCode::BAD_REQUEST);
                    return;
                }
                foreach ($mValue as $sMatch) {
                    if (!\PH7\GenderTypeUserCore::isGenderValid($sMatch)) {
                        $this->jsonResponse(['status' => 'error', 'message' => 'Invalid match_sex value: ' . $sMatch], StatusCode::BAD_REQUEST);
                        return;
                    }
                }
                $mValue = implode(',', $mValue);
            }

            // Validate sex
            if ($sField === 'sex' && !\PH7\GenderTypeUserCore::isGenderValid($mValue)) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Invalid sex value'], StatusCode::BAD_REQUEST);
                return;
            }

            // Description goes to members_info table
            $sTable = $sField === 'description'
                ? \PH7\DbTableName::MEMBER_INFO
                : \PH7\DbTableName::MEMBER;

            $this->oUserModel->updateProfile($sField, $mValue, $iProfileId, $sTable);
            $aUpdates++;

            // Update session data if needed
            if ($sField === 'firstName') {
                $oSession->set('member_first_name', $mValue);
            } elseif ($sField === 'sex') {
                $oSession->set('member_sex', $mValue);
            }
        }

        if ($aUpdates === 0) {
            $this->jsonResponse(['status' => 'error', 'message' => 'No valid fields to update'], StatusCode::BAD_REQUEST);
            return;
        }

        $sMatchSex = isset($aData['matchSex']) ? implode(',', $aData['matchSex']) : '';

        $this->jsonResponse([
            'status' => 'success',
            'profile_id' => $iProfileId,
            'first_name' => $aData['firstName'] ?? '',
            'last_name' => $aData['lastName'] ?? '',
            'sex' => $aData['sex'] ?? '',
            'match_sex' => $sMatchSex,
            'description' => $aData['description'] ?? '',
        ]);
    }

    /**
     * POST /oauth2/user/update-avatar
     * Upload a new profile picture (multipart form-data with 'avatar' file field).
     */
    public function updateAvatar(): void
    {
        if (!UserCore::auth()) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Not authenticated'], StatusCode::UNAUTHORIZED);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => 'error', 'message' => 'POST required'], StatusCode::METHOD_NOT_ALLOWED);
            return;
        }

        if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
            $this->jsonResponse(['status' => 'error', 'message' => 'No file uploaded or upload error'], StatusCode::BAD_REQUEST);
            return;
        }

        $oSession = new \PH7\Framework\Session\Session;
        $iProfileId = (int) $oSession->get('member_id');
        $sUsername = $oSession->get('member_username');

        $iApproved = isDebug() || \PH7\Framework\Mvc\Model\DbConfig::getSetting('avatarManualApproval') == 0 ? 1 : 0;

        $oUserCore = new UserCore;
        $bResult = $oUserCore->setAvatar($iProfileId, $sUsername, $_FILES['avatar']['tmp_name'], $iApproved);

        if (!$bResult) {
            $this->jsonResponse(
                ['status' => 'error', 'message' => 'Failed to upload avatar. Check file type (JPG/PNG/GIF/WEBP).'],
                StatusCode::BAD_REQUEST
            );
            return;
        }

        // Clear model cache to force fresh reads
        $this->oUserModel->clearCache();

        $oUser = $this->oUserModel->readProfile($iProfileId);
        $sAvatarUrl = $this->getAvatarUrl($oUser);

        $this->jsonResponse([
            'status' => 'success',
            'avatar_url' => $sAvatarUrl,
            'approved' => (int) ($oUser->approvedAvatar ?? 0),
        ]);
    }

    /**
     * GET /oauth2/user/avatar/{username}
     * Serve the user's stored avatar image, falling back to a random avatar.
     */
    public function avatar(): void
    {
        $sUsername = $this->httpRequest->get('username', 'string');

        if (empty($sUsername)) {
            http_response_code(400);
            exit;
        }

        $sAvatarDir = PH7_PATH_ROOT . '_protected/data/system/modules/user/avatar/img/' . $sUsername . '/';

        if (is_dir($sAvatarDir) && ($aFiles = glob($sAvatarDir . '*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE)) && !empty($aFiles)) {
            $sFile = $aFiles[0];
            $sExt = strtolower(pathinfo($sFile, PATHINFO_EXTENSION));
            $aMimeMap = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp'];
            header('Content-Type: ' . ($aMimeMap[$sExt] ?? 'image/jpeg'));
            header('Cache-Control: public, max-age=31536000, immutable');
            readfile($sFile);
            exit;
        }

        // Fall back to random avatar — reuse existing randomavatar logic inline
        $sDir = PH7_PATH_ROOT . '_protected/data/cache/random-avatars/';
        if (!is_dir($sDir)) {
            @mkdir($sDir, 0755, true);
        }

        $sHash = md5('avatar_' . $sUsername);
        $sFile = $sDir . $sHash . '.jpg';

        if (!file_exists($sFile)) {
            $rCh = curl_init('https://thispersondoesnotexist.com/');
            curl_setopt_array($rCh, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; pH7Builder)',
            ]);
            $sImg = curl_exec($rCh);
            $iCode = curl_getinfo($rCh, CURLINFO_HTTP_CODE);
            curl_close($rCh);

            if ($iCode === 200 && !empty($sImg)) {
                file_put_contents($sFile, $sImg);
            }
        }

        if (file_exists($sFile)) {
            header('Content-Type: image/jpeg');
            header('Cache-Control: public, max-age=31536000, immutable');
        } else {
            header('Content-Type: image/svg+xml');
            echo '<svg xmlns="http://www.w3.org/2000/svg" width="150" height="150" viewBox="0 0 150 150"><rect fill="#e5e7eb" width="150" height="150"/><circle fill="#9ca3af" cx="75" cy="50" r="20"/><ellipse fill="#9ca3af" cx="75" cy="110" rx="40" ry="25"/></svg>';
            exit;
        }

        readfile($sFile);
        exit;
    }

    public function randomavatar(): void
    {
        $sUsername = $this->httpRequest->get('username', 'string');

        if (empty($sUsername)) {
            http_response_code(400);
            exit;
        }

        $sDir = PH7_PATH_ROOT . '_protected/data/cache/random-avatars/';

        if (!is_dir($sDir)) {
            @mkdir($sDir, 0755, true);
        }

        $sHash = md5('avatar_' . $sUsername);
        $sFile = $sDir . $sHash . '.jpg';

        if (!file_exists($sFile)) {
            $rCh = curl_init('https://thispersondoesnotexist.com/');
            curl_setopt_array($rCh, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; pH7Builder)',
            ]);
            $sImg = curl_exec($rCh);
            $iCode = curl_getinfo($rCh, CURLINFO_HTTP_CODE);
            curl_close($rCh);

            if ($iCode === 200 && !empty($sImg)) {
                file_put_contents($sFile, $sImg);
            }
        }

        if (file_exists($sFile)) {
            header('Content-Type: image/jpeg');
            header('Cache-Control: public, max-age=31536000, immutable');
        } else {
            header('Content-Type: image/svg+xml');
            echo '<svg xmlns="http://www.w3.org/2000/svg" width="150" height="150" viewBox="0 0 150 150"><rect fill="#e5e7eb" width="150" height="150"/><circle fill="#9ca3af" cx="75" cy="50" r="20"/><ellipse fill="#9ca3af" cx="75" cy="110" rx="40" ry="25"/></svg>';
            exit;
        }

        readfile($sFile);
        exit;
    }

    private function getAvatarUrl(\stdClass $oUser): string
    {
        $sSex = strtolower($oUser->sex ?? 'visitor');
        $sUsername = $oUser->username ?? '';

        if (!empty($oUser->avatar) && !empty($oUser->approvedAvatar)) {
            return PH7_URL_DATA_SYS_MOD . 'user/avatar/img/' . $sUsername . '/' . $oUser->avatar;
        }

        if (empty($sUsername)) {
            return PH7_URL_ROOT . 'templates/themes/base/img/icon/' . $sSex . '_no_picture-150.svg';
        }

        return PH7_URL_ROOT . 'oauth2/user/random-avatar/' . $sUsername;
    }

    private function validateTokenAndGetUserId(): string
    {
        $oServer = OAuth2ServerFactory::getResourceServer();
        $oRequest = $this->createServerRequest();
        $oRequest = $oServer->validateAuthenticatedRequest($oRequest);

        return $oRequest->getAttribute('oauth_user_id');
    }
}
