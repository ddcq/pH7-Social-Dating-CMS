<?php
/**
 * OAuth2 Browse (Meet People) API Controller
 *
 * Session-based member browsing with filters and pagination,
 * powering the Lit "Meet People" SPA.
 *
 * @package PH7 / OAuth2 / Controller
 */

namespace PH7;

use PH7\Framework\Navigation\Page;
use PH7\Framework\Mvc\Model\DbConfig;
use PH7\JustHttp\StatusCode;

class BrowseController extends MainController
{
    private const MAX_PROFILES_PER_PAGE = 52;

    private UserCoreModel $oUserModel;
    private Page $oPage;

    public function __construct()
    {
        parent::__construct();

        $this->oUserModel = new UserCoreModel;
        $this->oPage = new Page;
    }

    /**
     * GET /oauth2/browse
     * Browse members with optional filters and pagination.
     *
     * Supported query params: keyword, sex[], match_sex, min_age, max_age,
     * country, city, online, avatar, order, sort, page
     */
    public function index(): void
    {
        if (!UserCore::auth()) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Not authenticated'], StatusCode::UNAUTHORIZED);
            return;
        }

        $aParams = $this->buildSearchParams();

        $iTotalUsers = $this->oUserModel->search($aParams, true, null, null);
        $iTotalPages = $this->oPage->getTotalPages($iTotalUsers, self::MAX_PROFILES_PER_PAGE);
        $iCurrentPage = $this->oPage->getCurrentPage();

        $aRows = $this->oUserModel->search(
            $aParams,
            false,
            $this->oPage->getFirstItem(),
            $this->oPage->getNbItemsPerPage()
        );

        $aUsers = [];
        foreach ($aRows as $oUser) {
            $aUsers[] = [
                'profile_id' => (int) ($oUser->profileId ?? 0),
                'username' => $oUser->username ?? '',
                'first_name' => $oUser->firstName ?? '',
                'last_name' => $oUser->lastName ?? '',
                'sex' => $oUser->sex ?? '',
                'match_sex' => $oUser->matchSex ?? '',
                'birth_date' => $oUser->birthDate ?? '',
                'age' => $this->calcAge($oUser->birthDate ?? ''),
                'country' => $oUser->country ?? '',
                'city' => $oUser->city ?? '',
                'avatar_url' => $this->getAvatarUrl($oUser),
                'join_date' => $oUser->joinDate ?? '',
                'last_activity' => $oUser->lastActivity ?? '',
                'is_online' => $this->isOnline($oUser),
            ];
        }

        $this->jsonResponse([
            'status' => 'success',
            'total' => (int) $iTotalUsers,
            'total_pages' => (int) $iTotalPages,
            'current_page' => (int) $iCurrentPage,
            'per_page' => self::MAX_PROFILES_PER_PAGE,
            'users' => $aUsers,
        ]);
    }

    /**
     * Map incoming request query params to UserCoreModel::search() keys.
     */
    private function buildSearchParams(): array
    {
        $aGet = $_GET;
        $aParams = [];

        $sKeyword = trim((string) ($aGet['keyword'] ?? ''));
        if ($sKeyword !== '') {
            $aParams[SearchQueryCore::KEYWORD] = $sKeyword;
        }

        $aSex = $aGet['sex'] ?? [];
        if (is_array($aSex) && !empty($aSex)) {
            $aValid = [];
            foreach ($aSex as $sSex) {
                $sSex = strtolower((string) $sSex);
                if (GenderTypeUserCore::isGenderValid($sSex) && !in_array($sSex, $aValid, true)) {
                    $aValid[] = $sSex;
                }
            }
            if (!empty($aValid)) {
                $aParams[SearchQueryCore::SEX] = $aValid;
            }
        }

        $sMatchSex = trim((string) ($aGet['match_sex'] ?? ''));
        if ($sMatchSex !== '') {
            $aParams[SearchQueryCore::MATCH_SEX] = $sMatchSex;
        }

        $iMinAge = (int) ($aGet['min_age'] ?? 0);
        $iMaxAge = (int) ($aGet['max_age'] ?? 0);
        if ($iMinAge > 0 || $iMaxAge > 0) {
            $aParams[SearchQueryCore::MIN_AGE] = $iMinAge > 0 ? $iMinAge : 18;
            $aParams[SearchQueryCore::MAX_AGE] = $iMaxAge > 0 ? $iMaxAge : 99;
        }

        $sCountry = strtoupper(trim((string) ($aGet['country'] ?? '')));
        if ($sCountry !== '' && strlen($sCountry) === 2) {
            $aParams[SearchQueryCore::COUNTRY] = $sCountry;
        }

        $sCity = trim((string) ($aGet['city'] ?? ''));
        if ($sCity !== '') {
            $aParams[SearchQueryCore::CITY] = $sCity;
        }

        if (!empty($aGet['online'])) {
            $aParams[SearchQueryCore::ONLINE] = 1;
        }

        if (!empty($aGet['avatar'])) {
            $aParams[SearchQueryCore::AVATAR] = 1;
        }

        $sOrder = strtolower(trim((string) ($aGet['order'] ?? '')));
        if ($sOrder !== '') {
            $aParams[SearchQueryCore::ORDER] = $sOrder;
        }

        $sSort = strtoupper(trim((string) ($aGet['sort'] ?? '')));
        if ($sSort !== '') {
            $aParams[SearchQueryCore::SORT] = $sSort;
        }

        return $aParams;
    }

    private function calcAge(string $sBirthDate): int
    {
        if (empty($sBirthDate)) {
            return 0;
        }

        try {
            $oBirth = new \DateTime($sBirthDate);
            $oNow = new \DateTime;
            return (int) $oBirth->diff($oNow)->y;
        } catch (\Exception $oExcept) {
            return 0;
        }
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
