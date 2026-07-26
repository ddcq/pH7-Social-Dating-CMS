<?php
/**
 * OAuth2 Comments API Controller
 *
 * Session-based comment endpoints for profiles, pictures, videos, etc.
 *
 * @package PH7 / OAuth2 / Controller
 */

namespace PH7;

use PDO;
use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\JustHttp\StatusCode;

class CommentController extends MainController
{
    private const COMMENTS_PER_PAGE = 15;
    private const WAIT_TIME_MINUTES = 2;

    private CommentModel $oCommentModel;

    public function __construct()
    {
        parent::__construct();

        require_once PH7_PATH_SYS . 'modules/comment/models/CommentModel.php';
        $this->oCommentModel = new CommentModel;
    }

    /**
     * GET /oauth2/comments/{type}/{id}?page=...
     */
    public function read(): void
    {
        $iParamCount = func_num_args();
        $sType = $iParamCount > 0 ? (string) func_get_arg(0) : ($_GET['type'] ?? '');
        $iItemId = $iParamCount > 1 ? (int) func_get_arg(1) : (int) ($_GET['id'] ?? 0);

        $sType = strtolower($sType);
        $aValidTypes = ['profile', 'picture', 'video', 'blog', 'note'];
        if (!in_array($sType, $aValidTypes, true)) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Invalid comment type. Must be: profile, picture, video, blog, or note'], StatusCode::BAD_REQUEST);
            return;
        }

        if ($iItemId <= 0) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Invalid item ID'], StatusCode::BAD_REQUEST);
            return;
        }

        $iPage = max(1, (int) ($_GET['page'] ?? 1));
        $iLimit = self::COMMENTS_PER_PAGE;
        $iOffset = ($iPage - 1) * $iLimit;

        $aComments = $this->oCommentModel->read($iItemId, '1', $iOffset, $iLimit, $sType);
        $iTotal = $this->oCommentModel->total($iItemId, $sType);

        $aResult = [];
        foreach ($aComments as $oComment) {
            $aResult[] = [
                'commentId' => (int) $oComment->commentId,
                'comment' => $oComment->comment,
                'sender' => (int) $oComment->sender,
                'username' => $oComment->username ?? '',
                'firstName' => $oComment->firstName ?? '',
                'sex' => $oComment->sex ?? '',
                'createdDate' => $oComment->createdDate,
                'updatedDate' => $oComment->updatedDate,
            ];
        }

        $iTotalPages = max(1, (int) ceil($iTotal / $iLimit));

        $this->jsonResponse([
            'status' => 'success',
            'comments' => $aResult,
            'total' => $iTotal,
            'total_pages' => $iTotalPages,
            'current_page' => $iPage,
            'per_page' => $iLimit,
        ]);
    }

    /**
     * POST /oauth2/comments/{type}/{id}
     */
    public function add(): void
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
        $sType = $iParamCount > 0 ? (string) func_get_arg(0) : ($_GET['type'] ?? '');
        $iItemId = $iParamCount > 1 ? (int) func_get_arg(1) : (int) ($_GET['id'] ?? 0);

        $sType = strtolower($sType);
        $aValidTypes = ['profile', 'picture', 'video', 'blog', 'note'];
        if (!in_array($sType, $aValidTypes, true)) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Invalid comment type'], StatusCode::BAD_REQUEST);
            return;
        }

        if ($iItemId <= 0) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Invalid item ID'], StatusCode::BAD_REQUEST);
            return;
        }

        $aData = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $iSenderId = (int) $this->session->get('member_id');
        $sComment = trim((string) ($aData['comment'] ?? ''));

        if ($sComment === '') {
            $this->jsonResponse(['status' => 'error', 'message' => 'comment is required'], StatusCode::BAD_REQUEST);
            return;
        }

        if ($this->oCommentModel->isDuplicateContent($iSenderId, $sComment, $sType)) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Duplicate content detected'], StatusCode::CONFLICT);
            return;
        }

        $sNow = (new CDateTime)->get();
        if (!$this->oCommentModel->checkWaitSend($iSenderId, self::WAIT_TIME_MINUTES, $sNow, $sType)) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Please wait before posting another comment'], StatusCode::TOO_MANY_REQUESTS);
            return;
        }

        $bCreated = $this->oCommentModel->add($sComment, $iItemId, $iSenderId, '1', $sNow, $sType);

        if ($bCreated) {
            $this->jsonResponse(['status' => 'success', 'message' => 'Comment posted successfully']);
        } else {
            $this->jsonResponse(['status' => 'error', 'message' => 'Failed to post comment'], StatusCode::INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * DELETE /oauth2/comments/{commentId}
     */
    public function delete(): void
    {
        if (!UserCore::auth()) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Not authenticated'], StatusCode::UNAUTHORIZED);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
            $this->jsonResponse(['status' => 'error', 'message' => 'DELETE required'], StatusCode::METHOD_NOT_ALLOWED);
            return;
        }

        $iParamCount = func_num_args();
        $iCommentId = $iParamCount > 0 ? (int) func_get_arg(0) : (int) ($_GET['comment_id'] ?? 0);

        if ($iCommentId <= 0) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Invalid comment ID'], StatusCode::BAD_REQUEST);
            return;
        }

        $iSenderId = (int) $this->session->get('member_id');
        $aValidTypes = ['profile', 'picture', 'video', 'blog', 'note'];

        foreach ($aValidTypes as $sType) {
            $oComment = $this->oCommentModel->get($iCommentId, '1', $sType);
            if ($oComment && (int) $oComment->sender === $iSenderId) {
                $bDeleted = $this->oCommentModel->delete($iCommentId, (int) $oComment->recipient, $iSenderId, $sType);
                if ($bDeleted) {
                    $this->jsonResponse(['status' => 'success', 'message' => 'Comment deleted']);
                } else {
                    $this->jsonResponse(['status' => 'error', 'message' => 'Failed to delete comment'], StatusCode::INTERNAL_SERVER_ERROR);
                }
                return;
            }
        }

        $this->jsonResponse(['status' => 'error', 'message' => 'Comment not found or not authorized'], StatusCode::NOT_FOUND);
    }

    /**
     * GET /oauth2/comments/{type}/{id}/count
     */
    public function count(): void
    {
        $iParamCount = func_num_args();
        $sType = $iParamCount > 0 ? (string) func_get_arg(0) : ($_GET['type'] ?? '');
        $iItemId = $iParamCount > 1 ? (int) func_get_arg(1) : (int) ($_GET['id'] ?? 0);

        $sType = strtolower($sType);
        $aValidTypes = ['profile', 'picture', 'video', 'blog', 'note'];
        if (!in_array($sType, $aValidTypes, true)) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Invalid comment type'], StatusCode::BAD_REQUEST);
            return;
        }

        $iTotal = $this->oCommentModel->total($iItemId, $sType);

        $this->jsonResponse([
            'status' => 'success',
            'count' => $iTotal,
        ]);
    }
}
