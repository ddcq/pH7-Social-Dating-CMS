<?php
/**
 * OAuth2 Hot or Not API Controller
 *
 * Session-based "hot or not" game: returns a random candidate the viewer
 * can vote on (hot / not), and records the vote on the member's rating.
 *
 * @package PH7 / OAuth2 / Controller
 */

namespace PH7;

use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\JustHttp\StatusCode;
use PDO;

class HotornotController extends MainController
{
    private UserCoreModel $oUserModel;

    public function __construct()
    {
        parent::__construct();

        $this->oUserModel = new UserCoreModel;
    }

    /**
     * GET /oauth2/hotornot
     * Returns a random candidate to rate (filtered by the viewer's match sex
     * and excluding themselves when logged in).
     */
    public function browse(): void
    {
        $iProfileId = UserCore::auth() ? (int) $this->session->get('member_id') : null;
        $oData = $this->getCandidate($iProfileId);

        if (empty($oData)) {
            $this->jsonResponse([
                'status' => 'empty',
                'message' => 'No more profiles to rate right now. Come back later!',
                'is_logged' => UserCore::auth(),
            ]);
            return;
        }

        [$iVotes, $fScore] = $this->readRating((int) $oData->profileId);

        $this->jsonResponse([
            'status' => 'success',
            'is_logged' => UserCore::auth(),
            'profile_id' => (int) $oData->profileId,
            'username' => $oData->username,
            'first_name' => $oData->firstName,
            'sex' => $oData->sex,
            'age' => $this->calcAge($oData->birthDate ?? ''),
            'avatar_url' => $this->getAvatarUrl($oData),
            'score' => $iVotes > 0 ? round($fScore / $iVotes, 1) : 0.0,
            'votes' => $iVotes,
        ]);
    }

    /**
     * POST /oauth2/hotornot/vote
     * Body: { "id": <profileId>, "score": <0|1> }
     * Records a vote (1 = hot, 0 = not) and returns the updated average score.
     */
    public function vote(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => 'error', 'message' => 'POST required'], StatusCode::METHOD_NOT_ALLOWED);
            return;
        }

        if (!UserCore::auth()) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Not authenticated'], StatusCode::UNAUTHORIZED);
            return;
        }

        $iVoterId = (int) $this->session->get('member_id');
        $aBody = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $iId = (int) ($aBody['id'] ?? 0);
        $fScore = (float) ($aBody['score'] ?? 0);

        if ($iId <= 0) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Invalid id'], StatusCode::BAD_REQUEST);
            return;
        }

        if ($iVoterId === $iId) {
            $this->jsonResponse(['status' => 'error', 'message' => 'You cannot vote for yourself.'], StatusCode::FORBIDDEN);
            return;
        }

        [$iVotes, $fCurrent] = $this->readRating($iId);
        $iVotes += 1;
        $fNew = $fCurrent + $fScore;

        $rStmt = Db::getInstance()->prepare(
            'UPDATE' . Db::prefix(DbTableName::MEMBER) .
            'SET votes = :votes, score = :score WHERE profileId = :id'
        );
        $rStmt->bindValue(':votes', $iVotes, PDO::PARAM_INT);
        $rStmt->bindValue(':score', $fNew);
        $rStmt->bindValue(':id', $iId, PDO::PARAM_INT);
        $rStmt->execute();
        Db::free($rStmt);

        $this->jsonResponse([
            'status' => 'success',
            'score' => round($fNew / $iVotes, 1),
            'votes' => $iVotes,
        ]);
    }

    /**
     * Pick a random member with an approved avatar.
     * When logged in, exclude self and restrict to the viewer's match sex.
     */
    private function getCandidate(?int $iProfileId): ?\stdClass
    {
        $sSql = 'SELECT m.profileId, m.username, m.firstName, m.sex, m.birthDate, m.avatar, m.approvedAvatar
                 FROM ' . Db::prefix(DbTableName::MEMBER) . ' m
                 WHERE (m.username <> :ghost) AND (m.ban = 0)
                   AND (m.avatar IS NOT NULL) AND (m.approvedAvatar = :approved)';

        if (!empty($iProfileId)) {
            $sSql .= ' AND (m.profileId <> :profileId) AND FIND_IN_SET(m.sex, :matchSex)';
        }

        $sSql .= ' ORDER BY RAND() LIMIT 1';

        $rStmt = Db::getInstance()->prepare($sSql);
        $rStmt->bindValue(':ghost', PH7_GHOST_USERNAME, PDO::PARAM_STR);
        $rStmt->bindValue(':approved', 1, PDO::PARAM_INT);

        if (!empty($iProfileId)) {
            $rStmt->bindValue(':profileId', $iProfileId, PDO::PARAM_INT);
            $rStmt->bindValue(':matchSex', $this->oUserModel->getMatchSex($iProfileId), PDO::PARAM_STR);
        }

        $rStmt->execute();
        $oRow = $rStmt->fetch(PDO::FETCH_OBJ);
        Db::free($rStmt);

        return $oRow ?: null;
    }

    /**
     * Read the current votes/score directly (bypasses the rating cache).
     *
     * @return array{0: int, 1: float}
     */
    private function readRating(int $iId): array
    {
        $rStmt = Db::getInstance()->prepare(
            'SELECT votes, score FROM' . Db::prefix(DbTableName::MEMBER) . 'WHERE profileId = :id LIMIT 1'
        );
        $rStmt->bindValue(':id', $iId, PDO::PARAM_INT);
        $rStmt->execute();
        $oRow = $rStmt->fetch(PDO::FETCH_OBJ);
        Db::free($rStmt);

        return $oRow ? [(int) $oRow->votes, (float) $oRow->score] : [0, 0.0];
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
