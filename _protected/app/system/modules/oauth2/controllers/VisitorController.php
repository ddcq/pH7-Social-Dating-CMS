<?php
/**
 * OAuth2 Visitor Tracking API Controller
 *
 * Session-based "who viewed my profile" endpoints.
 *
 * @package PH7 / OAuth2 / Controller
 */

namespace PH7;

use PDO;
use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\JustHttp\StatusCode;

class VisitorController extends MainController
{
    private const VISITORS_PER_PAGE = 20;

    /**
     * GET /oauth2/user/visitors?page=...
     */
    public function index(): void
    {
        if (!UserCore::auth()) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Not authenticated'], StatusCode::UNAUTHORIZED);
            return;
        }

        $iProfileId = (int) $this->session->get('member_id');
        $iPage = max(1, (int) ($_GET['page'] ?? 1));
        $iLimit = self::VISITORS_PER_PAGE;
        $iOffset = ($iPage - 1) * $iLimit;

        $rStmt = Db::getInstance()->prepare(
            'SELECT who.visitorId, who.lastVisit, m.username, m.firstName, m.sex, m.avatar, m.lastActivity FROM' .
            Db::prefix(DbTableName::MEMBER_WHO_VIEW) . 'AS who LEFT JOIN' .
            Db::prefix(DbTableName::MEMBER) . 'AS m ON who.visitorId = m.profileId' .
            ' WHERE who.profileId = :profileId AND m.ban = 0' .
            ' ORDER BY who.lastVisit DESC LIMIT :offset, :limit'
        );
        $rStmt->bindValue(':profileId', $iProfileId, PDO::PARAM_INT);
        $rStmt->bindParam(':offset', $iOffset, PDO::PARAM_INT);
        $rStmt->bindParam(':limit', $iLimit, PDO::PARAM_INT);
        $rStmt->execute();
        $aVisitors = $rStmt->fetchAll(PDO::FETCH_OBJ);
        Db::free($rStmt);

        $rCount = Db::getInstance()->prepare(
            'SELECT COUNT(who.visitorId) FROM' .
            Db::prefix(DbTableName::MEMBER_WHO_VIEW) . 'AS who LEFT JOIN' .
            Db::prefix(DbTableName::MEMBER) . 'AS m ON who.visitorId = m.profileId' .
            ' WHERE who.profileId = :profileId AND m.ban = 0'
        );
        $rCount->bindValue(':profileId', $iProfileId, PDO::PARAM_INT);
        $rCount->execute();
        $iTotal = (int) $rCount->fetchColumn();
        Db::free($rCount);

        $aResult = [];
        foreach ($aVisitors as $oVisitor) {
            $aResult[] = [
                'profileId' => (int) $oVisitor->visitorId,
                'username' => $oVisitor->username ?? '',
                'firstName' => $oVisitor->firstName ?? '',
                'sex' => $oVisitor->sex ?? '',
                'avatar' => $oVisitor->avatar ?? '',
                'lastVisit' => $oVisitor->lastVisit ?? '',
                'lastActivity' => $oVisitor->lastActivity ?? '',
            ];
        }

        $iTotalPages = max(1, (int) ceil($iTotal / $iLimit));

        $this->jsonResponse([
            'status' => 'success',
            'visitors' => $aResult,
            'total' => $iTotal,
            'total_pages' => $iTotalPages,
            'current_page' => $iPage,
            'per_page' => $iLimit,
        ]);
    }

    /**
     * GET /oauth2/user/visitors/count
     */
    public function count(): void
    {
        if (!UserCore::auth()) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Not authenticated'], StatusCode::UNAUTHORIZED);
            return;
        }

        $iProfileId = (int) $this->session->get('member_id');

        $rStmt = Db::getInstance()->prepare(
            'SELECT COUNT(visitorId) FROM' . Db::prefix(DbTableName::MEMBER_WHO_VIEW) .
            ' WHERE profileId = :profileId'
        );
        $rStmt->bindValue(':profileId', $iProfileId, PDO::PARAM_INT);
        $rStmt->execute();
        $iCount = (int) $rStmt->fetchColumn();
        Db::free($rStmt);

        $this->jsonResponse([
            'status' => 'success',
            'count' => $iCount,
        ]);
    }
}
