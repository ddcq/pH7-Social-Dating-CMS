<?php
/**
 * OAuth2 Forum API Controller
 *
 * Session-based forum/discussions endpoints.
 *
 * @package PH7 / OAuth2 / Controller
 */

namespace PH7;

use PDO;
use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\JustHttp\StatusCode;

class ForumController extends MainController
{
    private const TOPICS_PER_PAGE = 20;
    private const MESSAGES_PER_PAGE = 15;
    private const WAIT_TIME_TOPIC_MINUTES = 2;
    private const WAIT_TIME_REPLY_MINUTES = 1;

    private ForumModel $oForumModel;

    public function __construct()
    {
        parent::__construct();

        require_once PH7_PATH_SYS . 'modules/forum/models/ForumModel.php';
        $this->oForumModel = new ForumModel;
    }

    /**
     * GET /oauth2/forum/categories
     */
    public function categories(): void
    {
        $aCategories = $this->oForumModel->getCategory();

        $aResult = [];
        foreach ($aCategories as $oCategory) {
            $iForumCount = $this->countForumsInCategory((int) $oCategory->categoryId);
            $aResult[] = [
                'categoryId' => (int) $oCategory->categoryId,
                'title' => $oCategory->title,
                'forumCount' => $iForumCount,
            ];
        }

        $this->jsonResponse([
            'status' => 'success',
            'categories' => $aResult,
        ]);
    }

    /**
     * GET /oauth2/forum?category_id=...&page=...
     */
    public function index(): void
    {
        $iCategoryId = (int) ($_GET['category_id'] ?? 0);
        $iPage = max(1, (int) ($_GET['page'] ?? 1));
        $iLimit = self::TOPICS_PER_PAGE;
        $iOffset = ($iPage - 1) * $iLimit;

        if ($iCategoryId > 0) {
            $oForums = $this->oForumModel->getForumsByCategoryId($iCategoryId, $iOffset, $iLimit);
            $oCategory = $this->oForumModel->getCategory($iCategoryId);
            $sCategoryTitle = $oCategory ? $oCategory->title : '';
        } else {
            $oForums = $this->oForumModel->getForum(null, $iOffset, $iLimit);
            $sCategoryTitle = '';
        }

        $aResult = [];
        foreach ($oForums as $oForum) {
            $iTopicCount = $this->oForumModel->totalTopics((int) $oForum->forumId);
            $aResult[] = [
                'forumId' => (int) $oForum->forumId,
                'name' => $oForum->name,
                'description' => $oForum->description,
                'categoryId' => (int) $oForum->categoryId,
                'topicCount' => $iTopicCount,
                'createdDate' => $oForum->createdDate,
            ];
        }

        $iTotal = $this->oForumModel->totalForums(null, $iCategoryId > 0 ? $iCategoryId : null);
        $iTotalPages = max(1, (int) ceil($iTotal / $iLimit));

        $this->jsonResponse([
            'status' => 'success',
            'forums' => $aResult,
            'total' => $iTotal,
            'total_pages' => $iTotalPages,
            'current_page' => $iPage,
            'per_page' => $iLimit,
            'categoryTitle' => $sCategoryTitle,
        ]);
    }

    /**
     * GET /oauth2/forum/topics?forum_id=...&page=...
     */
    public function topics(): void
    {
        $iForumId = (int) ($_GET['forum_id'] ?? 0);
        if ($iForumId <= 0) {
            $this->jsonResponse(['status' => 'error', 'message' => 'forum_id required'], StatusCode::BAD_REQUEST);
            return;
        }

        $iPage = max(1, (int) ($_GET['page'] ?? 1));
        $iLimit = self::TOPICS_PER_PAGE;
        $iOffset = ($iPage - 1) * $iLimit;

        $oForum = $this->oForumModel->getForum($iForumId);
        if (!$oForum) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Forum not found'], StatusCode::NOT_FOUND);
            return;
        }

        $oTopics = $this->oForumModel->getTopic(
            $oForum->name,
            $iForumId,
            null,
            null,
            null,
            '1',
            $iOffset,
            $iLimit
        );

        $aResult = [];
        foreach ($oTopics as $oTopic) {
            $iMsgCount = $this->oForumModel->totalMessages((int) $oTopic->topicId);
            $aResult[] = [
                'topicId' => (int) $oTopic->topicId,
                'title' => $oTopic->title,
                'message' => mb_substr($oTopic->message, 0, 200),
                'profileId' => (int) $oTopic->profileId,
                'username' => $oTopic->username ?? '',
                'firstName' => $oTopic->firstName ?? '',
                'sex' => $oTopic->sex ?? '',
                'views' => (int) ($oTopic->views ?? 0),
                'messageCount' => $iMsgCount,
                'createdDate' => $oTopic->createdDate,
            ];
        }

        $iTotal = $this->oForumModel->totalTopics($iForumId);
        $iTotalPages = max(1, (int) ceil($iTotal / $iLimit));

        $this->jsonResponse([
            'status' => 'success',
            'forum' => [
                'forumId' => (int) $oForum->forumId,
                'name' => $oForum->name,
                'description' => $oForum->description,
            ],
            'topics' => $aResult,
            'total' => $iTotal,
            'total_pages' => $iTotalPages,
            'current_page' => $iPage,
            'per_page' => $iLimit,
        ]);
    }

    /**
     * GET /oauth2/forum/topic/{id}?page=...
     */
    public function topic(): void
    {
        $iParamCount = func_num_args();
        $iTopicId = $iParamCount > 0 ? (int) func_get_arg(0) : (int) ($_GET['topic_id'] ?? 0);

        if ($iTopicId <= 0) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Invalid topic ID'], StatusCode::BAD_REQUEST);
            return;
        }

        $iPage = max(1, (int) ($_GET['page'] ?? 1));
        $iLimit = self::MESSAGES_PER_PAGE;
        $iOffset = ($iPage - 1) * $iLimit;

        $oMessages = $this->oForumModel->getMessage(
            $iTopicId,
            null,
            null,
            '1',
            $iOffset,
            $iLimit,
            Db::ASC
        );

        if (empty($oMessages)) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Topic not found or no messages'], StatusCode::NOT_FOUND);
            return;
        }

        $aMessages = [];
        foreach ($oMessages as $oMsg) {
            $sUsername = $oMsg->username ?? '';
            $sAvatar = ($oMsg->avatar ?? '') && ($oMsg->approvedAvatar ?? 0) ? $oMsg->avatar : '';
            $aMessages[] = [
                'messageId' => (int) $oMsg->messageId,
                'message' => $oMsg->message,
                'profileId' => (int) $oMsg->profileId,
                'username' => $sUsername,
                'firstName' => $oMsg->firstName ?? '',
                'sex' => $oMsg->sex ?? '',
                'avatar_uri' => $sAvatar
                    ? '/data/system/modules/user/avatar/img/' . rawurlencode($sUsername) . '/' . $sAvatar
                    : '/data/system/modules/user/avatar/img/' . rawurlencode($sUsername) . '/a.png',
                'createdDate' => $oMsg->createdDate,
                'updatedDate' => $oMsg->updatedDate,
            ];
        }

        $iTotal = $this->oForumModel->totalMessages($iTopicId);
        $iTotalPages = max(1, (int) ceil($iTotal / $iLimit));

        $this->jsonResponse([
            'status' => 'success',
            'topic' => [
                'topicId' => $iTopicId,
                'title' => $oMessages[0]->title ?? '',
                'forumId' => (int) ($oMessages[0]->forumId ?? 0),
                'forumName' => $oMessages[0]->name ?? '',
            ],
            'messages' => $aMessages,
            'total' => $iTotal,
            'total_pages' => $iTotalPages,
            'current_page' => $iPage,
            'per_page' => $iLimit,
        ]);
    }

    /**
     * POST /oauth2/forum/topic
     */
    public function createtopic(): void
    {
        if (!UserCore::auth()) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Not authenticated'], StatusCode::UNAUTHORIZED);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => 'error', 'message' => 'POST required'], StatusCode::METHOD_NOT_ALLOWED);
            return;
        }

        $aData = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $iProfileId = (int) $this->session->get('member_id');
        $iForumId = (int) ($aData['forum_id'] ?? 0);
        $sTitle = trim((string) ($aData['title'] ?? ''));
        $sMessage = trim((string) ($aData['message'] ?? ''));

        if ($iForumId <= 0 || $sTitle === '' || $sMessage === '') {
            $this->jsonResponse(['status' => 'error', 'message' => 'forum_id, title, and message are required'], StatusCode::BAD_REQUEST);
            return;
        }

        if (mb_strlen($sTitle) > 255) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Title must be 255 characters or less'], StatusCode::BAD_REQUEST);
            return;
        }

        $oForum = $this->oForumModel->getForum($iForumId);
        if (!$oForum) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Forum not found'], StatusCode::NOT_FOUND);
            return;
        }

        if ($this->oForumModel->isDuplicateTopic($iProfileId, $sMessage)) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Duplicate content detected'], StatusCode::CONFLICT);
            return;
        }

        $sNow = (new CDateTime)->get();
        if (!$this->oForumModel->checkWaitTopic($iProfileId, self::WAIT_TIME_TOPIC_MINUTES, $sNow)) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Please wait before creating another topic'], StatusCode::TOO_MANY_REQUESTS);
            return;
        }

        $bCreated = $this->oForumModel->addTopic($iProfileId, $iForumId, $sTitle, $sMessage, $sNow);

        if ($bCreated) {
            $this->jsonResponse([
                'status' => 'success',
                'message' => 'Topic created successfully',
            ]);
        } else {
            $this->jsonResponse(['status' => 'error', 'message' => 'Failed to create topic'], StatusCode::INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * POST /oauth2/forum/topic/{id}/reply
     */
    public function reply(): void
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
        $iTopicId = $iParamCount > 0 ? (int) func_get_arg(0) : (int) ($_GET['topic_id'] ?? 0);

        if ($iTopicId <= 0) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Invalid topic ID'], StatusCode::BAD_REQUEST);
            return;
        }

        $aData = json_decode((string) file_get_contents('php://input'), true) ?? [];
        $iProfileId = (int) $this->session->get('member_id');
        $sMessage = trim((string) ($aData['message'] ?? ''));

        if ($sMessage === '') {
            $this->jsonResponse(['status' => 'error', 'message' => 'message is required'], StatusCode::BAD_REQUEST);
            return;
        }

        if ($this->oForumModel->isDuplicateMessage($iProfileId, $sMessage)) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Duplicate content detected'], StatusCode::CONFLICT);
            return;
        }

        $sNow = (new CDateTime)->get();
        if (!$this->oForumModel->checkWaitReply($iTopicId, $iProfileId, self::WAIT_TIME_REPLY_MINUTES, $sNow)) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Please wait before sending another reply'], StatusCode::TOO_MANY_REQUESTS);
            return;
        }

        $bCreated = $this->oForumModel->addMessage($iProfileId, $iTopicId, $sMessage, $sNow);

        if ($bCreated) {
            $this->jsonResponse([
                'status' => 'success',
                'message' => 'Reply sent successfully',
            ]);
        } else {
            $this->jsonResponse(['status' => 'error', 'message' => 'Failed to send reply'], StatusCode::INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * GET /oauth2/forum/search?q=...&page=...
     */
    public function search(): void
    {
        $sQuery = trim((string) ($_GET['q'] ?? ''));
        if ($sQuery === '') {
            $this->jsonResponse(['status' => 'error', 'message' => 'Search query required'], StatusCode::BAD_REQUEST);
            return;
        }

        $iPage = max(1, (int) ($_GET['page'] ?? 1));
        $iLimit = self::TOPICS_PER_PAGE;
        $iOffset = ($iPage - 1) * $iLimit;

        $iTotal = $this->oForumModel->search($sQuery, true, 'createdDate', Db::DESC, 0, 0);
        $aTopics = $this->oForumModel->search($sQuery, false, 'createdDate', Db::DESC, $iOffset, $iLimit);

        $aResult = [];
        foreach ($aTopics as $oTopic) {
            $aResult[] = [
                'topicId' => (int) $oTopic->topicId,
                'title' => $oTopic->title,
                'message' => mb_substr($oTopic->message, 0, 200),
                'profileId' => (int) $oTopic->profileId,
                'username' => $oTopic->username ?? '',
                'firstName' => $oTopic->firstName ?? '',
                'forumId' => (int) $oTopic->forumId,
                'forumName' => $oTopic->name ?? '',
                'createdDate' => $oTopic->createdDate,
            ];
        }

        $iTotalPages = max(1, (int) ceil($iTotal / $iLimit));

        $this->jsonResponse([
            'status' => 'success',
            'topics' => $aResult,
            'total' => $iTotal,
            'total_pages' => $iTotalPages,
            'current_page' => $iPage,
            'per_page' => $iLimit,
        ]);
    }

    /**
     * Count forums in a category.
     */
    private function countForumsInCategory(int $iCategoryId): int
    {
        $rStmt = Db::getInstance()->prepare(
            'SELECT COUNT(forumId) FROM' . Db::prefix(DbTableName::FORUM) . 'WHERE categoryId = :categoryId'
        );
        $rStmt->bindValue(':categoryId', $iCategoryId, PDO::PARAM_INT);
        $rStmt->execute();
        $iCount = (int) $rStmt->fetchColumn();
        Db::free($rStmt);

        return $iCount;
    }
}
