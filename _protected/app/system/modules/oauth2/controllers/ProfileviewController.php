<?php
/**
 * OAuth2 Public Profile View API Controller (session-based)
 *
 * Powers the Lit "View Profile" SPA, mirroring the legacy
 * cool-profile-page module (avatar, info fields, mail/friend/like actions).
 *
 * @package PH7 / OAuth2 / Controller
 */

namespace PH7;

use PH7\Framework\Analytics\Statistic as ViewStatistic;
use PH7\Framework\Mvc\Model\Statistic as StatisticModel;
use PH7\Framework\Mvc\Model\DbConfig;
use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\DbTableName;
use PH7\JustHttp\StatusCode;

class ProfileviewController extends MainController
{
    private UserCoreModel $oUserModel;
    private ?int $iVisitorId = null;

    public function __construct()
    {
        parent::__construct();

        $this->oUserModel = new UserCoreModel;
        $oSession = new \PH7\Framework\Session\Session;
        $this->iVisitorId = (int) $oSession->get('member_id');
    }

    /**
     * GET /oauth2/user/view/{id}
     * Public profile data for the Lit SPA.
     */
    public function view($iId = 0): void
    {
        $iId = (int) $this->httpRequest->get('id', 'int');
        $oUser = $this->oUserModel->readProfile($iId);
        if (empty($oUser->profileId)) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Profile not found'], StatusCode::NOT_FOUND);
            return;
        }

        $bAuth = UserCore::auth();
        $bOwn = $this->iVisitorId === (int) $oUser->profileId;

        // Privacy checks (mirrors ProfileBaseController::initPrivacy)
        $oPrivacy = $this->oUserModel->getPrivacySetting($iId);
        $sPrivacyError = '';
        if (!$bAuth && $oPrivacy->privacyProfile == PrivacyCore::ONLY_USERS) {
            $sPrivacyError = 'This profile is only visible to members. Please login or register to see it.';
        } elseif ($oPrivacy->privacyProfile == PrivacyCore::ONLY_ME && !$bOwn) {
            $sPrivacyError = 'This profile is not available to you.';
        }

        $oFields = $this->oUserModel->getInfoFields($iId);

        $sFirstName = !empty($oUser->firstName) ? ucfirst($oUser->firstName) : '';
        $sLastName = !empty($oUser->lastName) ? ucfirst($oUser->lastName) : '';
        $sMiddleName = !empty($oFields->middleName) ? ucfirst($oFields->middleName) : '';

        $sCountry = $oFields->country ?? '';
        $sCity = !empty($oFields->city) ? ucfirst($oFields->city) : '';
        $sState = !empty($oFields->state) ? ucfirst($oFields->state) : '';
        $sPunchline = $oFields->punchline ?? '';
        $sDescription = $oFields->description ?? '';
        $sZipCode = $oFields->zipCode ?? '';
        $sHeight = $oFields->height ?? '';
        $sWeight = $oFields->weight ?? '';
        $sWebsite = $oFields->website ?? '';
        $sSocial = $oFields->socialNetworkSite ?? '';

        $iAge = UserBirthDateCore::getAgeFromBirthDate($oUser->birthDate);

        // Friend status
        $sFriendStatus = 'none';
        if ($bAuth && !$bOwn) {
            $sFriendStatus = $this->getFriendStatus($this->iVisitorId, $iId);
        }

        // Count profile views
        ViewStatistic::setView($iId, DbTableName::MEMBER);

        $this->jsonResponse([
            'status' => 'success',
            'is_logged' => $bAuth,
            'is_own_profile' => $bOwn,
            'privacy_error' => $sPrivacyError,
            'profile_id' => (int) $oUser->profileId,
            'username' => $oUser->username,
            'first_name' => $sFirstName,
            'last_name' => $sLastName,
            'middle_name' => $sMiddleName,
            'sex' => $oUser->sex,
            'match_sex' => $oUser->matchSex,
            'age' => $iAge,
            'birth_date' => $oUser->birthDate,
            'avatar_url' => $this->getAvatarUrl($oUser),
            'is_online' => $this->isOnline($oUser),
            'country' => $sCountry,
            'country_label' => !empty($sCountry) ? t($sCountry) : '',
            'city' => $sCity,
            'state' => $sState,
            'zip_code' => $sZipCode,
            'height' => $sHeight,
            'weight' => $sWeight,
            'website' => $sWebsite,
            'social_network_site' => $sSocial,
            'punchline' => $sPunchline,
            'description' => $sDescription,
            'join_date' => $oUser->joinDate,
            'last_activity' => $oUser->lastActivity,
            'views' => (int) StatisticModel::getView($iId, DbTableName::MEMBER),
            'friend_status' => $sFriendStatus,
            'mail_link' => $bAuth
                ? '/mail#compose?to=' . rawurlencode($oUser->username)
                : '/login',
        ]);
    }

    /**
     * POST /oauth2/user/view/{id}/friend?act=add|delete
     * Add or remove a friendship (mirrors the legacy friend links).
     */
    public function friend($iId = 0): void
    {
        $iId = (int) $this->httpRequest->get('id', 'int');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => 'error', 'message' => 'POST required'], StatusCode::METHOD_NOT_ALLOWED);
            return;
        }

        if (!UserCore::auth()) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Not authenticated'], StatusCode::UNAUTHORIZED);
            return;
        }

        $oUser = $this->oUserModel->readProfile($iId);
        if (empty($oUser->profileId) || $this->iVisitorId === (int) $oUser->profileId) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Invalid request'], StatusCode::BAD_REQUEST);
            return;
        }

        $sAct = strtolower((string) ($_GET['act'] ?? ''));
        $sDate = (new \PH7\Framework\Date\CDateTime)->get()->dateTime('Y-m-d H:i:s');

        if ($sAct === 'add') {
            $rStmt = Db::getInstance()->prepare(
                'INSERT INTO' . Db::prefix(DbTableName::MEMBER_FRIEND) .
                '(profileId, friendId, pending, requestDate) VALUES (:profileId, :friendId, :pending, :requestDate)'
            );
            $rStmt->bindValue(':profileId', $this->iVisitorId, \PDO::PARAM_INT);
            $rStmt->bindValue(':friendId', $iId, \PDO::PARAM_INT);
            $rStmt->bindValue(':pending', FriendCoreModel::PENDING_REQUEST, \PDO::PARAM_INT);
            $rStmt->bindValue(':requestDate', $sDate, \PDO::PARAM_STR);
            $rStmt->execute();
            Db::free($rStmt);
            $sStatus = 'pending';
        } elseif ($sAct === 'delete') {
            $rStmt = Db::getInstance()->prepare(
                'DELETE FROM' . Db::prefix(DbTableName::MEMBER_FRIEND) .
                'WHERE (profileId = :profileId AND friendId = :friendId) OR (profileId = :friendId AND friendId = :profileId)'
            );
            $rStmt->bindValue(':profileId', $this->iVisitorId, \PDO::PARAM_INT);
            $rStmt->bindValue(':friendId', $iId, \PDO::PARAM_INT);
            $rStmt->execute();
            Db::free($rStmt);
            $sStatus = 'none';
        } else {
            $this->jsonResponse(['status' => 'error', 'message' => 'Unknown action'], StatusCode::BAD_REQUEST);
            return;
        }

        $this->jsonResponse(['status' => 'success', 'friend_status' => $sStatus]);
    }

    /**
     * POST /oauth2/user/view/{id}/like
     * Toggle a "like" on the profile (mirrors the legacy like widget).
     */
    public function like($iId = 0): void
    {
        $iId = (int) $this->httpRequest->get('id', 'int');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => 'error', 'message' => 'POST required'], StatusCode::METHOD_NOT_ALLOWED);
            return;
        }

        $oUser = $this->oUserModel->readProfile($iId);
        if (empty($oUser->profileId)) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Profile not found'], StatusCode::NOT_FOUND);
            return;
        }

        $sKey = 'profile-' . $iId;
        $oLikeModel = new LikeCoreModel;
        $oResult = $oLikeModel->select($sKey);

        $iVotes = 0;
        if (!empty($oResult)) {
            foreach ($oResult as $mRow) {
                $iVotes = (int) $mRow->votes;
            }
            // Already voted before: just refresh the vote timestamp/IP.
            $oLikeModel->update($sKey, \PH7\Framework\Ip\Ip::get());
        } else {
            $oLikeModel->insert($sKey, \PH7\Framework\Ip\Ip::get());
            $iVotes = 1;
        }

        $this->jsonResponse([
            'status' => 'success',
            'votes' => $iVotes,
        ]);
    }

    private function isOnline(\stdClass $oUser): bool
    {
        $iStatus = (int) ($oUser->userStatus ?? 0);
        $sLastActivity = $oUser->lastActivity ?? '';

        if ($iStatus !== UserCoreModel::ONLINE_STATUS || empty($sLastActivity)) {
            return false;
        }

        $iTimeout = (int) DbConfig::getSetting('userTimeout');
        $iTimeout = $iTimeout > 0 ? $iTimeout : 1;

        try {
            $oLast = new \DateTime($sLastActivity);
            $oNow = new \DateTime;
            $iDiff = ($oNow->getTimestamp() - $oLast->getTimestamp()) / 60;
            return $iDiff <= $iTimeout;
        } catch (\Exception $oExcept) {
            return false;
        }
    }

    private function getFriendStatus(int $iVisitorId, int $iProfileId): string
    {
        $rStmt = Db::getInstance()->prepare(
            'SELECT pending FROM' . Db::prefix(DbTableName::MEMBER_FRIEND) .
            'WHERE (profileId = :a AND friendId = :b) OR (profileId = :b AND friendId = :a) LIMIT 1'
        );
        $rStmt->bindValue(':a', $iVisitorId, \PDO::PARAM_INT);
        $rStmt->bindValue(':b', $iProfileId, \PDO::PARAM_INT);
        $rStmt->execute();
        $mPending = $rStmt->fetchColumn();
        Db::free($rStmt);

        if ($mPending === false) {
            return 'none';
        }

        return ((int) $mPending === FriendCoreModel::PENDING_REQUEST) ? 'pending' : 'approved';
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
}
