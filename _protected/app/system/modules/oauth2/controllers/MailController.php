<?php
/**
 * OAuth2 Mail API Controller
 *
 * Provides mail/message API endpoints for the messaging SPA.
 *
 * @package PH7 / OAuth2 / Controller
 */

namespace PH7;

use PDO;
use PH7\JustHttp\StatusCode;
use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\Framework\Date\CDateTime;
use PH7\Framework\Mail\Mail;

class MailController extends MainController
{
    protected MailModel $oMailModel;

    public function __construct()
    {
        parent::__construct();
        require_once PH7_PATH_SYS . 'modules/mail/models/MailModel.php';
        $this->oMailModel = new MailModel;
    }

    /**
     * GET /oauth2/mail/conversations
     * List all conversations grouped by member.
     */
    public function conversations(): void
    {
        if (!$this->isSessionValid()) {
            return;
        }

        $iProfileId = (int) $this->session->get('member_id');
        $aConvs = $this->oMailModel->getConversations($iProfileId);

        $aResult = [];
        foreach ($aConvs as $aConv) {
            $aAvatar = $this->getAvatarData($aConv['username'], $aConv['first_name'], $aConv['sex']);
            $aResult[] = [
                'profile_id' => $aConv['profile_id'],
                'username' => $aConv['username'],
                'first_name' => $aConv['first_name'],
                'last_message' => $aConv['last_message'],
                'last_date' => $aConv['last_date'],
                'last_message_id' => $aConv['last_message_id'],
                'is_unread' => $aConv['is_unread'],
                'needs_reply' => $aConv['needs_reply'],
                'avatar_url' => $aAvatar['url'],
            ];
        }

        $this->jsonResponse([
            'status' => 'success',
            'data' => $aResult,
        ]);
    }

    /**
     * GET /oauth2/mail/conversation/{userId}
     * Get all messages in a conversation with a specific user.
     * Auto-marks unread messages as read.
     */
    public function conversation(): void
    {
        if (!$this->isSessionValid()) {
            return;
        }

        $iProfileId = (int) $this->session->get('member_id');
        $iOtherId = (int) $this->httpRequest->get('user_id', 'int');

        if ($iOtherId <= 0) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Invalid user ID.'], StatusCode::BAD_REQUEST);
            return;
        }

        $aMessages = $this->oMailModel->getConversationThread($iProfileId, $iOtherId);

        $this->oMailModel->markConversationRead($iProfileId, $iOtherId);

        $oUserModel = new UserCoreModel;
        $oUser = $oUserModel->readProfile($iOtherId);
        $aAvatar = $this->getAvatarData($oUser->username ?? '', $oUser->firstName ?? '');

        $this->jsonResponse([
            'status' => 'success',
            'data' => [
                'profile_id' => $iOtherId,
                'username' => $oUser->username ?? '',
                'first_name' => $oUser->firstName ?? '',
                'avatar_url' => $aAvatar['url'],
                'messages' => $aMessages,
            ]
        ]);
    }

    /**
     * GET /oauth2/mail/inbox
     * List inbox messages with pagination.
     */
    public function inbox(): void
    {
        if (!$this->isSessionValid()) {
            return;
        }

        $iProfileId = (int) $this->session->get('member_id');
        $iPage = max(1, (int)($this->httpRequest->get('page', 'int') ?? 1));
        $iLimit = 10;
        $iOffset = ($iPage - 1) * $iLimit;
        $sSearch = $this->httpRequest->get('search', 'string') ?? '';

        $iTotal = $this->oMailModel->search($sSearch, true, 'sendDate', 2, 0, 0, $iProfileId, MailModel::INBOX);
        $oMsgs = $this->oMailModel->search($sSearch, false, 'sendDate', 2, $iOffset, $iLimit, $iProfileId, MailModel::INBOX);

        $this->jsonResponse([
            'status' => 'success',
            'data' => $this->formatMessageList($oMsgs, $iProfileId),
            'pagination' => [
                'page' => $iPage,
                'per_page' => $iLimit,
                'total' => (int) $iTotal,
                'pages' => (int) ceil($iTotal / $iLimit)
            ]
        ]);
    }

    /**
     * GET /oauth2/mail/outbox
     * List sent messages with pagination.
     */
    public function outbox(): void
    {
        if (!$this->isSessionValid()) {
            return;
        }

        $iProfileId = (int) $this->session->get('member_id');
        $iPage = max(1, (int)($this->httpRequest->get('page', 'int') ?? 1));
        $iLimit = 10;
        $iOffset = ($iPage - 1) * $iLimit;
        $sSearch = $this->httpRequest->get('search', 'string') ?? '';

        $iTotal = $this->oMailModel->search($sSearch, true, 'sendDate', 2, 0, 0, $iProfileId, MailModel::OUTBOX);
        $oMsgs = $this->oMailModel->search($sSearch, false, 'sendDate', 2, $iOffset, $iLimit, $iProfileId, MailModel::OUTBOX);

        $this->jsonResponse([
            'status' => 'success',
            'data' => $this->formatMessageList($oMsgs, $iProfileId, true),
            'pagination' => [
                'page' => $iPage,
                'per_page' => $iLimit,
                'total' => (int) $iTotal,
                'pages' => (int) ceil($iTotal / $iLimit)
            ]
        ]);
    }

    /**
     * GET /oauth2/mail/trash
     * List trashed messages with pagination.
     */
    public function trash(): void
    {
        if (!$this->isSessionValid()) {
            return;
        }

        $iProfileId = (int) $this->session->get('member_id');
        $iPage = max(1, (int)($this->httpRequest->get('page', 'int') ?? 1));
        $iLimit = 10;
        $iOffset = ($iPage - 1) * $iLimit;
        $sSearch = $this->httpRequest->get('search', 'string') ?? '';

        $iTotal = $this->oMailModel->search($sSearch, true, 'sendDate', 2, 0, 0, $iProfileId, MailModel::TRASH);
        $oMsgs = $this->oMailModel->search($sSearch, false, 'sendDate', 2, $iOffset, $iLimit, $iProfileId, MailModel::TRASH);

        $this->jsonResponse([
            'status' => 'success',
            'data' => $this->formatMessageList($oMsgs, $iProfileId),
            'pagination' => [
                'page' => $iPage,
                'per_page' => $iLimit,
                'total' => (int) $iTotal,
                'pages' => (int) ceil($iTotal / $iLimit)
            ]
        ]);
    }

    /**
     * GET /oauth2/mail/read/{id}
     * Read a single message (inbox/outbox/trash).
     */
    public function read(): void
    {
        if (!$this->isSessionValid()) {
            return;
        }

        $iProfileId = (int) $this->session->get('member_id');
        $iMsgId = (int) $this->httpRequest->get('id', 'int');

        if ($iMsgId <= 0) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Invalid message ID'], StatusCode::BAD_REQUEST);
            return;
        }

        // Try inbox first
        $oMsg = $this->oMailModel->readMsg($iProfileId, $iMsgId);

        if ($oMsg) {
            $this->oMailModel->setReadMsg($iMsgId);
            $bIsUnread = false;
        } else {
            // Try sent
            $oMsg = $this->oMailModel->readSentMsg($iProfileId, $iMsgId);
            if ($oMsg) {
                $isOutbox = true;
                $bIsUnread = false;
            } else {
                // Try trash
                $oMsg = $this->oMailModel->readTrashMsg($iProfileId, $iMsgId);
                if (!$oMsg) {
                    $this->jsonResponse(['status' => 'error', 'message' => 'Message not found'], StatusCode::NOT_FOUND);
                    return;
                }
                $bIsUnread = false;
            }
        }

        $aAvatar = $this->getAvatarData($oMsg->username ?? '', $oMsg->firstName ?? '');

        $this->jsonResponse([
            'status' => 'success',
            'data' => [
                'message_id' => (int) $oMsg->messageId,
                'sender_id' => (int) $oMsg->sender,
                'recipient_id' => (int) $oMsg->recipient,
                'username' => $oMsg->username ?? '',
                'first_name' => $oMsg->firstName ?? '',
                'title' => $oMsg->title ?? '',
                'message' => $oMsg->message ?? '',
                'send_date' => $oMsg->sendDate ?? '',
                'status' => (int) $oMsg->status,
                'is_unread' => $bIsUnread,
                'avatar_url' => $aAvatar['url'],
                'avatar_approved' => $aAvatar['approved'],
            ]
        ]);
    }

    /**
     * POST /oauth2/mail/compose
     * Send a new message.
     */
    public function compose(): void
    {
        if (!$this->isSessionValid()) {
            return;
        }

        $iSenderId = (int) $this->session->get('member_id');
        $aData = json_decode(file_get_contents('php://input'), true);

        if (empty($aData['recipient']) || empty($aData['title']) || empty($aData['message'])) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Recipient, subject, and message are required.'], StatusCode::BAD_REQUEST);
            return;
        }

        $sRecipient = trim($aData['recipient']);
        $sTitle = substr(trim($aData['title']), 0, 30);
        $sMessage = trim($aData['message']);

        // Resolve recipient username to profile ID
        $oUserModel = new UserCoreModel;
        $iRecipientId = $oUserModel->getId(null, $sRecipient);

        if (!$iRecipientId || $iRecipientId <= 0) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Recipient not found.'], StatusCode::NOT_FOUND);
            return;
        }

        if ((int) $iRecipientId === $iSenderId) {
            $this->jsonResponse(['status' => 'error', 'message' => 'You cannot send a message to yourself.'], StatusCode::BAD_REQUEST);
            return;
        }

        // Anti-flood check
        $iWaitTime = (int) \PH7\Framework\Mvc\Model\DbConfig::getSetting('sendMsgTime');
        if ($iWaitTime > 0 && !$this->oMailModel->checkWaitSend($iSenderId, $iWaitTime, (new CDateTime)->get()->dateTime('Y-m-d H:i:s'))) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Please wait before sending another message.'], StatusCode::TOO_MANY_REQUESTS);
            return;
        }

        // Duplicate check
        if ($this->oMailModel->isDuplicateContent($iSenderId, $sMessage)) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Duplicate content detected.'], StatusCode::CONFLICT);
            return;
        }

        $oDate = new CDateTime;
        $sDate = $oDate->get()->dateTime('Y-m-d H:i:s');

        $iMsgId = $this->oMailModel->sendMsg($iSenderId, (int) $iRecipientId, $sTitle, $sMessage, $sDate);

        if ($iMsgId) {
            $this->sendNotificationEmail((int) $iRecipientId, $iSenderId, $iMsgId, $sRecipient);

            $this->jsonResponse([
                'status' => 'success',
                'message' => 'Message sent successfully.',
                'message_id' => (int) $iMsgId
            ]);
        } else {
            $this->jsonResponse(['status' => 'error', 'message' => 'Failed to send message.'], StatusCode::INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * POST /oauth2/mail/{id}/trash
     * Move message to trash.
     */
    public function setTrash(): void
    {
        if (!$this->isSessionValid()) {
            return;
        }
        $this->setMessageAction('trash');
    }

    /**
     * POST /oauth2/mail/{id}/restore
     * Restore message from trash.
     */
    public function setRestore(): void
    {
        if (!$this->isSessionValid()) {
            return;
        }
        $this->setMessageAction('restore');
    }

    /**
     * POST /oauth2/mail/{id}/delete
     * Permanently delete message.
     */
    public function setDelete(): void
    {
        if (!$this->isSessionValid()) {
            return;
        }
        $this->setMessageAction('delete');
    }

    /**
     * GET /oauth2/mail/unread-count
     * Get unread message count.
     */
    public function unreadCount(): void
    {
        if (!$this->isSessionValid()) {
            return;
        }

        $iProfileId = (int) $this->session->get('member_id');
        $iCount = MailCoreModel::countUnreadMsg($iProfileId);

        $this->jsonResponse([
            'status' => 'success',
            'count' => $iCount
        ]);
    }

    /**
     * Handle trash/restore/delete actions.
     */
    private function setMessageAction(string $sMode): void
    {
        $iProfileId = (int) $this->session->get('member_id');
        $iMsgId = (int) $this->httpRequest->get('id', 'int');

        if ($iMsgId <= 0) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Invalid message ID'], StatusCode::BAD_REQUEST);
            return;
        }

        $bResult = $this->oMailModel->setTo($iProfileId, $iMsgId, $sMode);
        $sLabel = $sMode === 'delete' ? 'deleted' : ($sMode === 'restore' ? 'restored' : 'trashed');

        if ($bResult) {
            $this->jsonResponse(['status' => 'success', 'message' => "Message {$sLabel} successfully."]);
        } else {
            $this->jsonResponse(['status' => 'error', 'message' => "Failed to {$sMode} message."], StatusCode::INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Format a list of message objects for JSON response.
     */
    private function formatMessageList(iterable $oMsgs, int $iProfileId, bool $isOutbox = false): array
    {
        $aList = [];
        foreach ($oMsgs as $oMsg) {
            $aAvatar = $this->getAvatarData($oMsg->username ?? '', $oMsg->firstName ?? '');
            $aList[] = [
                'message_id' => (int) $oMsg->messageId,
                'sender_id' => (int) $oMsg->sender,
                'recipient_id' => (int) $oMsg->recipient,
                'username' => $oMsg->username ?? '',
                'first_name' => $oMsg->firstName ?? '',
                'title' => $oMsg->title ?? '',
                'send_date' => $oMsg->sendDate ?? '',
                'status' => (int) $oMsg->status,
                'is_unread' => !$isOutbox && (int) $oMsg->status === MailCoreModel::UNREAD_STATUS,
                'is_outbox' => $isOutbox || (int) $oMsg->sender === $iProfileId,
                'avatar_url' => $aAvatar['url'],
                'avatar_approved' => $aAvatar['approved'],
                'preview' => mb_substr($oMsg->message ?? '', 0, 80),
            ];
        }
        return $aList;
    }

    /**
     * Get avatar URL and approval status for a user.
     */
    private function getAvatarData(string $sUsername, string $sFirstName, string $sSex = 'visitor'): array
    {
        if (empty($sUsername)) {
            return ['url' => PH7_URL_ROOT . 'templates/themes/base/img/icon/visitor_no_picture-150.svg', 'approved' => false];
        }

        try {
            $oUserModel = new UserCoreModel;
            $iProfileId = $oUserModel->getId(null, $sUsername);
            if ($iProfileId) {
                $oUser = $oUserModel->readProfile($iProfileId);
                $sSex = strtolower($oUser->sex ?? $sSex);
                if (!empty($oUser->avatar) && !empty($oUser->approvedAvatar)) {
                    return [
                        'url' => PH7_URL_DATA_SYS_MOD . 'user/avatar/img/' . $sUsername . '/' . $oUser->avatar,
                        'approved' => true
                    ];
                }
            }
        } catch (\Exception $e) {
            // Fall through to default
        }

        if (!\PH7\GenderTypeUserCore::isGenderValid($sSex)) {
            $sSex = 'visitor';
        }
        return ['url' => PH7_URL_ROOT . 'templates/themes/base/img/icon/' . $sSex . '_no_picture-150.svg', 'approved' => false];
    }

    /**
     * Check if user is logged in via session.
     */
    private function isSessionValid(): bool
    {
        if (empty($this->session->get('member_id')) || empty($this->session->get('member_username'))) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Not authenticated.'], StatusCode::UNAUTHORIZED);
            return false;
        }
        return true;
    }

    /**
     * Send email notification to recipient if enabled and offline.
     */
    private function sendNotificationEmail(int $iRecipientId, int $iSenderId, int $iMsgId, string $sRecipientUsername): void
    {
        try {
            $oUserModel = new UserCoreModel;
            if (!$oUserModel->isNotification($iRecipientId, 'newMsg') || $oUserModel->isOnline($iRecipientId)) {
                return;
            }

            $sRecipientEmail = $oUserModel->getEmail($iRecipientId);
            if (empty($sRecipientEmail)) {
                return;
            }

            $oSender = $oUserModel->readProfile($iSenderId);
            $sSenderFirstName = !empty($oSender->firstName) ? ucfirst($oSender->firstName) : ucfirst(PH7_ADMIN_USERNAME);

            $sMessageHtml = t('Hello %0%!', $sRecipientUsername) . '<br />' .
                t('You received a new message from %0%', $sSenderFirstName) . '<br />' .
                '<a href="' . PH7_URL_ROOT . 'mail#inbox?id=' . $iMsgId . '">' . t('Click here') . '</a>' . t('to read your message.');

            $sSubject = t('New private message from %0% on %site_name%', $sSenderFirstName);

            (new Mail)->send([
                'to' => $sRecipientEmail,
                'subject' => $sSubject,
            ], $sMessageHtml);
        } catch (\Exception $e) {
            // Silently fail - notification is best-effort
        }
    }
}
