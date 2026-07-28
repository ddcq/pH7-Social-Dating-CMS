# ModerationService Layer — Research Findings

## 1. ModeratorController in admin123

**File:** `_protected/app/system/modules/admin123/controllers/ModeratorController.php`

The controller extends the MVC `Controller` base class and provides approval/disapproval/delete endpoints for all content types. It follows a strict pattern: each action method follows the same structure:

```php
public function approvedPictureAlbum(): void
{
    if ($this->oModeratorModel->approvedPictureAlbum(
        $this->httpRequest->post('album_id'),
        self::STR_APPROVE_STATUS
    )) {
        PictureCore::clearCache();
        $this->notifyUserForApprovedContent();
        // ... success message + redirect
    } else {
        // ... error message + redirect
    }
}
```

### Methods by content type

| Content Type | Approve | Disapprove | Delete |
|---|---|---|---|
| Picture Album | `approvedPictureAlbum` | `disapprovedPictureAlbum` | `deletePictureAlbum` |
| Picture | `approvedPhoto` | `disapprovedPhoto` | `deletePhoto` |
| Video Album | `approvedVideoAlbum` | `disapprovedVideoAlbum` | `deleteVideoAlbum` |
| Video | `approvedVideo` | `disapprovedVideo` | `deleteVideo` |
| Avatar | `approvedAvatar` | `disapprovedAvatar` | `deleteAvatar` |
| Background | `approvedBackground` | `disapprovedBackground` | `deleteBackground` |

### Key patterns in ModeratorController

1. **No transactions** — Each action is a single DB write with no atomicity guarantees.
2. **Notification pattern** — After approve/disapprove, calls `notifyUserForApprovedContent()` or `notifyUserForDisapprovedContent()` via `UserNotifier`.
3. **Cache clearing** — Explicit cache clearing after each action (e.g., `PictureCore::clearCache()`, `VideoCore::clearCache()`, custom `clearAvatarCache()`, `clearUserBgCache()`).
4. **Direct model instantiation** — Uses `new ModeratorModel` in constructor; no DI container.
5. **Hardcoded redirect URLs** — Uses `Uri::get(PH7_ADMIN_MOD, 'moderator', 'picturealbum')` pattern.
6. **Flash messages** — Sets `$this->sMsg` / `$this->sMsgType` (Design::SUCCESS_TYPE / Design::ERROR_TYPE).

---

## 2. ModeratorModel / ModeratorCoreModel

### ModeratorCoreModel (`_protected/app/system/core/models/ModeratorCoreModel.php`)

Extends `AdminCoreModel` → `UserCoreModel` → `Model`. Provides count methods for all pending content:

```php
public function totalPictureAlbums()   // SELECT COUNT(albumId) FROM ... WHERE approved = '0'
public function totalPictures()
public function totalVideoAlbums()
public function totalVideos()
public function totalAvatars()          // WHERE approvedAvatar = '0'
public function totalBackgrounds()       // WHERE approved = '0'
public function totalNotes()             // WHERE approved = '0'
```

### ModeratorModel (`_protected/app/system/modules/admin123/models/ModeratorModel.php`)

Extends `ModeratorCoreModel`. Adds `get*()` and `approved*()` / `delete*()` methods:

```php
// Fetch pending items (pagination)
public function getAlbumsPicture($iOffset, $iLimit)    // INNER JOIN member, WHERE approved='0' LIMIT offset,limit
public function getPictures($iOffset, $iLimit)
public function getAlbumsVideo($iOffset, $iLimit)
public function getVideos($iOffset, $iLimit)
public function getAvatars(int $iOffset, int $iLimit): array  // WHERE approvedAvatar = 0
public function getBackgrounds($iOffset, $iLimit)

// Approve/disapprove
public function approvedPictureAlbum($iAlbumId, $sStatus = '1')   // UPDATE ... SET approved = :status
public function approvedPicture($iPictureId, $sStatus = '1')
public function approvedVideoAlbum($iAlbumId, $sStatus = '1')
public function approvedVideo($iVideoId, $sStatus = '1')
public function approvedAvatar($iProfileId, $iStatus = 1)         // UPDATE member SET approvedAvatar = :status
public function approvedBackground($iProfileId, $iStatus = 1)

// Delete
public function deletePictureAlbum($iAlbumId)
public function deleteVideoAlbum($iAlbumId)
```

### Key patterns in the model layer

1. **Direct `Db::getInstance()` usage** — No abstraction over DB calls. Each method creates its own prepared statement.
2. **No transactions** — Each method is a single UPDATE/DELETE/INSERT with no wrapping.
3. **String-based status** — Picture/Video albums use `'0'`/`'1'` strings; Avatars/Backgrounds use integer `0`/`1`. This inconsistency is intentional (different DB columns use different types).
4. **Cache clearing is done in the controller**, not the model.

---

## 3. OAuth2 UserController

**File:** `_protected/app/system/modules/oauth2/controllers/UserController.php`

Extends `MainController` (not the base `Controller`). Provides REST API endpoints:

| Method | Endpoint | Auth | Description |
|---|---|---|---|
| `me()` | GET `/oauth2/user/me` | OAuth2 token | Get current user profile |
| `updateMe()` | PUT `/oauth2/user/update` | OAuth2 token | Update profile fields |
| `user(int $iId)` | GET `/oauth2/user/{id}` | OAuth2 token | Get user by ID |
| `users()` | GET `/oauth2/users` | OAuth2 token | List all users with pagination |
| `register()` | POST `/oauth2/user/register` | None | Create account + auto-login session |
| `profile()` | GET `/oauth2/user/profile` | Session cookie | Get profile via session auth |
| `updateProfile()` | PUT `/oauth2/user/update-profile` | Session cookie | Update profile via session |
| `updateAvatar()` | POST `/oauth2/user/update-avatar` | Session cookie | Upload avatar (multipart) |
| `randomavatar()` | GET `/oauth2/user/random-avatar/{username}` | None | Generate random avatar |

### Key patterns in UserController

1. **Two auth modes**: OAuth2 Bearer tokens (for API clients) and session cookies (for web frontend).
2. **`updateAvatar()` approval logic**: Uses `avatarManualApproval` config setting — if enabled, avatar starts as unapproved (`$iApproved = 0`).
3. **JSON responses** — All methods return JSON via `$this->jsonResponse(...)`.
4. **No moderation endpoints** — UserController has no ban, approve, or moderate methods. Those are in the admin module's UserController.
5. **`$this->oUserModel = new UserCoreModel`** in constructor — direct instantiation, no DI.

---

## 4. BrowseController

**File:** `_protected/app/system/modules/oauth2/controllers/BrowseController.php`

Extends `MainController`. Provides `GET /oauth2/browse` with filter parameters:

- `keyword`, `sex[]`, `match_sex`, `min_age`, `max_age`, `country`, `city`, `online`, `avatar`, `order`, `sort`, `page`

### Key patterns

1. **Search delegates to `UserCoreModel::search()`** — The controller maps query params to `SearchQueryCore` constants and passes them to the model.
2. **Pagination** via `Page` class.
3. **Online detection** — Checks `userStatus` and `lastActivity` against `userTimeout` config.
4. **Avatar URL construction** — Uses same pattern as UserController (approved avatar URL vs. default vs. random avatar endpoint).
5. **Returns JSON** with metadata (`total`, `total_pages`, `current_page`, `per_page`, `users`).

---

## 5. Utility/Service Classes in `_protected/app/system/core/classes/`

### Directory listing:

```
AdminCore.php           — Admin auth, profile deletion helpers
AdsCore.php             — Ad management
AffiliateCore.php       — Affiliate tracking
BirthdayCore.php        — Birthday handling
CommentCore.php         — Comment operations
CredentialStatusCore.php — Login credential constants
GenderTypeUserCore.php  — Gender validation
PictureCore.php         — Picture file operations + cache clearing
PrivacyCore.php         — Privacy settings
RegistrationCore.php    — Registration constants (EMAIL_ACTIVATION, NO_ACTIVATION)
SearchQueryCore.php     — Search parameter constants
UserCore.php            — User profile, avatar, background CRUD
VideoCore.php           — Video file operations + cache clearing
...more...
```

### Key classes for moderation:

- **`UserCore`** — `deleteAvatar()`, `deleteBackground()`, `setAvatar()`, `setBackground()`, all of which handle file deletion, DB updates, and cache clearing together.
- **`PictureCore`** — `clearCache()` static method.
- **`VideoCore`** — `clearCache()` static method.
- **`AdminCore`** — Extends `UserCore`, adds admin-specific auth (`isAdminPanel()`, `isRootProfileId()`).

---

## 6. Framework Service Registration / Dependency Injection

**There is NO formal service container or DI container in the pH7Builder framework.** The architecture uses:

1. **Singleton pattern** — Via `PH7\Framework\Pattern\Singleton` trait used throughout (`Db`, `Registry`, `Record`, `Cache`, `FrontController`, `Config`, etc.).

2. **Registry** (`_protected/framework/Registry/Registry.class.php`) — A global data store using `__get`/`__set`:
    ```php
    final class Registry {
        private static array $aData = [];
        use Singleton;
        public function __get($sName) { return self::$aData[$sName] ?? null; }
        public function __set($sName, $sValue) { self::$aData[$sName] = $sValue; }
    }
    ```
   Used by `Controller` base class to store `$this->registry`, `$this->view`, `$this->design`, etc.

3. **Controller base class** (at `_protected/framework/Mvc/Controller/Controller.class.php`) — Extends `Core` and auto-wires common dependencies in its constructor:
    ```php
    public function __construct() {
        parent::__construct();
        $this->ddosProtection();
        $this->assignSiteInfoRegistryVars();
        $this->assignGlobalTplVars();
        $this->view->setTemplateDir(...);
        $this->checkPerms();
        $this->checkModStatus();
        $this->checkBanStatus();
        $this->checkCountryBlacklist();
        $this->checkSiteStatus();
    }
    ```
   The `Core` base classes provide `$this->view`, `$this->design`, `$this->httpRequest`, `$this->session`, `$this->registry`, `$this->cache`, etc. as lazy-loaded or injected properties.

4. **Direct instantiation** — All controllers directly instantiate their models:
    ```php
    $this->oModeratorModel = new ModeratorModel;
    $this->oUserModel = new UserCoreModel;
    ```

5. **Bootstrap** (`_protected/app/Bootstrap.php`) — Singleton that loads autoloaders and launches `FrontController::getInstance()->runRouter()`.

6. **FrontController** — Singleton that reads routes from XML config, resolves module/controller/action, and instantiates the controller class, then calls the action method.

**No service locator, no container, no interfaces for service contracts.** This means a `ModerationService` would need to be a standalone class or a new pattern introduced into the codebase.

---

## 7. Database Transaction Patterns

### Current state: NO transactions in the moderation code

The `ModeratorController` and `ModeratorModel`/`ModeratorCoreModel` perform single SQL statements without any transaction wrapping. For example, `deletePictureAlbum()` in the controller does:

```php
// No transaction wrapping — two separate operations with no atomicity
(new PictureCoreModel)->deletePhoto($this->httpRequest->post('id'), $this->httpRequest->post('album_id'));
$this->oModeratorModel->deletePictureAlbum($this->httpRequest->post('album_id'));
```

### Framework-level transaction support exists in `Record` class

`_protected/framework/Mvc/Model/Engine/Record.class.php` uses `Db::getInstance()->beginTransaction()`, `commit()`, `rollBack()` in every method:

```php
public function delete($sTable, $sField, $sId)
{
    $oDb = Db::getInstance();
    $oDb->beginTransaction();
    try {
        $rStmt = $oDb->prepare('DELETE FROM' . Db::prefix($sTable) . "WHERE $sField = :id");
        $rStmt->bindParam(':id', $sId);
        $bStatus = $rStmt->execute();
        $oDb->commit();
        Db::free($rStmt);
        return $bStatus;
    } catch (Exception $oE) {
        $this->aErrors[] = $oE->getMessage();
        $oDb->rollBack();
        return false;
    }
}
```

Similarly, `insert()`, `update()`, and `query()` all wrap operations in try/catch with begin/commit/rollback.

### `Db` class transaction API

`_protected/framework/Mvc/Model/Engine/Db.class.php` exposes:

```php
public function beginTransaction() { return self::$oDb->beginTransaction(); }
public function commit()           { return self::$oDb->commit(); }
public function rollBack()         { return self::$oDb->rollBack(); }
```

`Db` is a Singleton (static `$oInstance`). The pattern for wrapping a transaction would be:

```php
Db::getInstance()->beginTransaction();
try {
    // ... multiple DB operations ...
    Db::getInstance()->commit();
} catch (Exception $oE) {
    Db::getInstance()->rollBack();
}
```

---

## 8. Ban Class

**File:** `_protected/framework/Security/Ban/Ban.class.php`

### Ban class structure

```php
class Ban {
    public const DIR = 'banned/';
    public const EXT = '.txt';
    public const USERNAME_FILE = 'username.txt';
    public const EMAIL_FILE = 'email.txt';
    public const WORD_FILE = 'word.txt';
    public const BANK_ACCOUNT_FILE = 'bank_account.txt';
    public const IP_FILE = 'ip.txt';
    private const COMMENT_SIGN = '#';

    use Statik; // Singleton pattern

    public static function isUsername(string $sVal): bool
    public static function isEmail(string $sVal): bool
    public static function isBankAccount(string $sVal): bool
    public static function isIp(string $sVal): bool
    public static function filterWord(string $sVal, bool $bWordReplace = true): string
}
```

### How it works

- Reads banned entries from flat text files in `PH7_PATH_APP_CONFIG . 'banned/'` (e.g., `banned/username.txt`, `banned/email.txt`).
- Case-insensitive matching via `strtolower()`.
- Email ban checks the domain part (after `@`) separately from the full email.
- Word filter replaces banned words with a configurable replacement string (from `DbConfig::getSetting('banWordReplace')`) or empty string.
- Lines starting with `#` are treated as comments.
- `is()` method: reads file → lowercases input → checks domain (if email) → checks full value with `in_array()`.
- `replace()` method: reads file → iterates banned words → `str_ireplace()` each banned word.

### Ban is used in `Controller::checkBanStatus()`

```php
private function checkBanStatus(): void
{
    if (Ban::isIp(Ip::get())) {
        Page::banned();
    }
}
```

This is an IP-level ban, not a user-level ban. User-level banning is done via the `ban` column in the `members` table (set via `AdminCoreModel::ban()`).

### Admin-level banning

In the admin `UserController`, banning means setting `ban = 1` in the `members` table:

```php
public function ban(): void
{
    $iId = $this->httpRequest->post('id');
    if ($this->oAdminModel->ban($iId, 1)) {
        $this->oUser->clearReadProfileCache($iId);
        $this->sMsg = t('The profile has been banned.');
    }
    // ... redirect
}
```

The `UserModeratable` interface defines the full set of moderation actions: `approve`, `disapprove`, `approveAll`, `disapproveAll`, `ban`, `unBan`, `delete`, `banAll`, `unBanAll`, `deleteAll`.

---

## 9. Notification / Email Patterns

### Mail Framework

**Interface:** `_protected/framework/Mail/Mailable.interface.php`

```php
interface Mailable {
    const HTML_FORMAT = 1;
    const TEXT_FORMAT = 2;
    const ALL_FORMATS = 3;
    public function send(array $aInfo, string $sContents, int $iFormatType): bool;
}
```

**Implementation:** `_protected/framework/Mail/Mail.class.php`

Uses Symfony Mailer (`Mailer` + `SendmailTransport`) with fallback to native PHP `mail()`. The `send()` method accepts:
- `$aInfo` — array with keys `from`, `to`, `subject`, `to_name`, `form_name`, `body`
- `$sContents` — HTML email body
- `$iFormatType` — `Mailable::HTML_FORMAT`, `Mailable::TEXT_FORMAT`, or `Mailable::ALL_FORMATS`

### UserNotifier (Moderation Email Notifications)

**File:** `_protected/app/system/modules/admin123/inc/class/UserNotifier.php`

This is the pattern used in `ModeratorController` to notify users when their content is approved/disapproved:

```php
class UserNotifier {
    const APPROVED_STATUS = 1;
    const DISAPPROVED_STATUS = 2;
    const MAIL_TEMPLATE_FILE = '/tpl/mail/sys/core/moderation/content_notifier.tpl';

    private Mailable $oMail;
    private Templatable $oView;
    private string $sEmail;
    private int $iType;

    public function __construct(Mailable $oMailEngine, Templatable $oView) { ... }

    public function setUserEmail($sUserEmail): self { ... }
    public function approvedContent(): self { $this->iType = self::APPROVED_STATUS; return $this; }
    public function disapprovedContent(): self { $this->iType = self::DISAPPROVED_STATUS; return $this; }
    public function send(): int { return $this->sendMessage(); }
}
```

Call chain in ModeratorController:

```php
$this->oUserNotifier
    ->setUserEmail($sUserEmail)
    ->approvedContent()
    ->send();
```

### Email sending in admin UserController (registration moderation)

The admin `UserController` has its own email sending pattern in `sendRegistrationMail()`:

```php
private function sendRegistrationMail(string $sSubject, stdClass $oUser): void
{
    $this->view->content = t('Hi %0%,', $oUser->firstName) . '<br />' . $this->sMsg;
    // ... build footer ...
    $sMessageHtml = $this->view->parseMail(
        PH7_PATH_SYS . 'global/' . PH7_VIEWS . PH7_TPL_MAIL_NAME . '/tpl/mail/sys/core/moderate_registration.tpl',
        $oUser->email
    );
    $aInfo = ['to' => $oUser->email, 'subject' => $sSubject];
    (new Mail)->send($aInfo, $sMessageHtml);
}
```

### UserNotifierString

**File:** `_protected/app/system/modules/admin123/inc/class/UserNotifierString.php` — Provides the subject and message text for approved/disapproved notifications, referenced by `UserNotifier::getNotifierSubject()` and `UserNotifier::getNotifierMessage()`.

---

## Summary of Patterns for a Shared ModerationService Layer

### What currently exists:
1. **ModeratorController** — admin123 module, handles all moderation HTTP endpoints for avatar/photo/video/album/background
2. **ModeratorModel** — thin data access layer with per-content-type methods
3. **UserNotifier** — sends email notifications for approved/disapproved content
4. **AdminCoreModel::ban()** — user-level banning via `ban` column in members table
5. **UserCore::deleteAvatar()/deleteBackground()** — file + DB + cache cleanup
6. **Ban class** — IP/username/email/word flat-file ban filter

### What is missing (opportunities for a Service layer):
1. **No transaction wrapping** — Multi-step operations (e.g., delete picture + delete album + remove files) are not atomic
2. **Duplicated pattern** — Every approve/disapprove/delete method follows the same 4-step pattern: model call → cache clear → notify user → redirect with flash message
3. **No shared abstraction** — Each content type is handled independently with no common interface
4. **Hardcoded model instantiation** — `new ModeratorModel`, `new PictureCoreModel`, `new VideoCoreModel` in controllers
5. **Cache clearing is scattered** — Done inline in controllers, not centralized
6. **Notification logic is duplicated** — `notifyUserForApprovedContent()` / `notifyUserForDisapprovedContent()` are private methods that could be shared
7. **No REST API for moderation** — The OAuth2 module has no moderation endpoints; moderation is only available in the admin panel
8. **Inconsistent status types** — String `'0'`/`'1'` for albums/pictures vs. integer `0`/`1` for avatars/backgrounds

### Recommended service layer design considerations:
- A `ModerationService` class (not extending Controller or Model) that wraps all moderation operations
- Use `Db::getInstance()->beginTransaction()`/`commit()`/`rollBack()` for atomic multi-step operations
- Accept injected dependencies (model instances, mailer, cache) via constructor for testability
- Provide a unified API: `approveContent(type, id)`, `disapproveContent(type, id)`, `deleteContent(type, id)`, `banUser(id)`, `unbanUser(id)`
- Centralize cache clearing, notification sending, and redirect response building
- Support both web (session-based) and API (OAuth2) consumers