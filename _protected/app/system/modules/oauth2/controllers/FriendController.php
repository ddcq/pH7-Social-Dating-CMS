<?php
/**
 * OAuth2 Friends API Controller
 *
 * Session-based friends management endpoints.
 *
 * @package PH7 / OAuth2 / Controller
 */

namespace PH7;

use PDO;
use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\JustHttp\StatusCode;

class FriendController extends MainController
{
    private const FRIENDS_PER_PAGE = 20;

    private FriendModel $oFriendModel;

    public function __construct()
    {
        parent::__construct();

        require_once PH7_PATH_SYS . 'modules/friend/models/FriendModel.php';
        $this->oFriendModel = new FriendModel;
    }

    /**
     * GET /oauth2/friends
     */
    public function index(): void
    {
        if (!UserCore::auth()) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Not authenticated'], StatusCode::UNAUTHORIZED);
            return;
        }

        $iProfileId = (int) $this->session->get('member_id');
        $iPage = max(1, (int) ($_GET['page'] ?? 1));
        $iLimit = self::FRIENDS_PER_PAGE;
        $iOffset = ($iPage - 1) * $iLimit;

        $iTotal = $this->oFriendModel->get($iProfileId, null, '', true, 'requestDate', Db::DESC, 0, 0);
        $aFriends = $this->oFriendModel->get($iProfileId, null, '', false, 'requestDate', Db::DESC, $iOffset, $iLimit);

        $aResult = [];
        foreach ($aFriends as $oFriend) {
            if ((int) $oFriend->pending === FriendCoreModel::APPROVED_REQUEST) {
                $aResult[] = [
                    'profileId' => (int) $oFriend->fdId,
                    'username' => $oFriend->username ?? '',
                    'firstName' => $oFriend->firstName ?? '',
                    'sex' => $oFriend->sex ?? '',
                ];
            }
        }

        $iTotalPages = max(1, (int) ceil($iTotal / $iLimit));

        $this->jsonResponse([
            'status' => 'success',
            'friends' => $aResult,
            'total' => $iTotal,
            'total_pages' => $iTotalPages,
            'current_page' => $iPage,
            'per_page' => $iLimit,
        ]);
    }

    /**
     * GET /oauth2/friends/pending
     */
    public function pending(): void
    {
        if (!UserCore::auth()) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Not authenticated'], StatusCode::UNAUTHORIZED);
            return;
        }

        $iProfileId = (int) $this->session->get('member_id');

        $aAll = $this->oFriendModel->get($iProfileId, null, '', false, 'requestDate', Db::DESC, 0, 1000);

        $aReceived = [];
        $aSent = [];

        foreach ($aAll as $oFriend) {
            if ((int) $oFriend->pending !== FriendCoreModel::PENDING_REQUEST) {
                continue;
            }

            $bIsReceived = (int) $oFriend->friendId === $iProfileId;
            $oEntry = [
                'profileId' => $bIsReceived ? (int) $oFriend->profileId : (int) $oFriend->friendId,
                'username' => $oFriend->username ?? '',
                'firstName' => $oFriend->firstName ?? '',
                'sex' => $oFriend->sex ?? '',
                'requestDate' => $oFriend->requestDate ?? '',
            ];

            if ($bIsReceived) {
                $aReceived[] = $oEntry;
            } else {
                $aSent[] = $oEntry;
            }
        }

        $this->jsonResponse([
            'status' => 'success',
            'received' => $aReceived,
            'sent' => $aSent,
        ]);
    }

    /**
     * POST /oauth2/friends/{profileId}/accept
     */
    public function accept(): void
    {
        if (!UserCore::auth()) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Not authenticated'], StatusCode::UNAUTHORIZED);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => 'error', 'message' => 'POST required'], StatusCode::METHOD_NOT_ALLOWED);
            return;
        }

        $iParamCount = func_num_args();
        $iFriendId = $iParamCount > 0 ? (int) func_get_arg(0) : (int) ($_GET['profile_id'] ?? 0);

        if ($iFriendId <= 0) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Invalid profile ID'], StatusCode::BAD_REQUEST);
            return;
        }

        $iProfileId = (int) $this->session->get('member_id');

        $bApproved = $this->oFriendModel->approval($iFriendId, $iProfileId);

        if ($bApproved) {
            $this->jsonResponse(['status' => 'success', 'message' => 'Friend request accepted']);
        } else {
            $this->jsonResponse(['status' => 'error', 'message' => 'Failed to accept friend request'], StatusCode::INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * POST /oauth2/friends/{profileId}/reject
     */
    public function reject(): void
    {
        if (!UserCore::auth()) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Not authenticated'], StatusCode::UNAUTHORIZED);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => 'error', 'message' => 'POST required'], StatusCode::METHOD_NOT_ALLOWED);
            return;
        }

        $iParamCount = func_num_args();
        $iFriendId = $iParamCount > 0 ? (int) func_get_arg(0) : (int) ($_GET['profile_id'] ?? 0);

        if ($iFriendId <= 0) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Invalid profile ID'], StatusCode::BAD_REQUEST);
            return;
        }

        $iProfileId = (int) $this->session->get('member_id');

        $bDeleted = $this->oFriendModel->delete($iFriendId, $iProfileId);

        if ($bDeleted) {
            $this->jsonResponse(['status' => 'success', 'message' => 'Friend request rejected']);
        } else {
            $this->jsonResponse(['status' => 'error', 'message' => 'Failed to reject friend request'], StatusCode::INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * GET /oauth2/friends/count
     */
    public function count(): void
    {
        if (!UserCore::auth()) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Not authenticated'], StatusCode::UNAUTHORIZED);
            return;
        }

        $iProfileId = (int) $this->session->get('member_id');
        $iTotal = FriendCoreModel::total($iProfileId);

        $this->jsonResponse([
            'status' => 'success',
            'count' => $iTotal,
        ]);
    }
}
