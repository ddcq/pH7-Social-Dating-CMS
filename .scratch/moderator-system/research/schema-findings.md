# pH7Builder Database Schema Research — Moderator Administration System

**Date:** 2026-07-28
**Repository:** C:\Users\DECLERCQ\dev\pH7-Social-Dating-CMS
**Branch:** research/schema-changes

---

## 1. `ph7_members` — Full CREATE TABLE

Source: `_install/data/sql/MySQL/pH7_Core.sql` lines 77–117

```sql
CREATE TABLE IF NOT EXISTS ph7_members (
  profileId int(10) unsigned NOT NULL AUTO_INCREMENT,
  email varchar(120) NOT NULL,
  username varchar(40) NOT NULL,
  password varchar(120) NOT NULL,
  firstName varchar(50) DEFAULT NULL,
  lastName varchar(50) DEFAULT NULL,
  birthDate date NULL,
  sex enum('male','female','couple') NOT NULL DEFAULT 'female',
  matchSex set('male','female','couple') NOT NULL DEFAULT 'male',
  ip varchar(45) NOT NULL DEFAULT '127.0.0.1',
  bankAccount varchar(150) DEFAULT NULL,
  groupId tinyint(2) unsigned NOT NULL DEFAULT 2,
  membershipDate datetime DEFAULT NULL,
  userStatus tinyint(1) unsigned NOT NULL DEFAULT 1, -- 0 = Offline, 1 = Online, 2 = Busy, 3 = Away
  joinDate datetime DEFAULT NULL,
  lastActivity datetime DEFAULT NULL,
  lastEdit datetime DEFAULT NULL,
  avatar varchar(50) DEFAULT NULL,
  approvedAvatar tinyint(1) unsigned NOT NULL DEFAULT 1,
  featured tinyint(1) unsigned NOT NULL DEFAULT 0,
  lang varchar(5) NOT NULL DEFAULT 'en_US',
  hashValidation varchar(40) DEFAULT NULL,
  isTwoFactorAuth enum('1','0') DEFAULT '0',
  twoFactorAuthSecret varchar(40) DEFAULT NULL,
  views int(11) unsigned NOT NULL DEFAULT 0,
  reference varchar(191) DEFAULT NULL,
  votes int(11) DEFAULT 0,
  score float DEFAULT 0,
  credits int(6) unsigned NOT NULL DEFAULT 0, -- Not used for the moment (maybe in the future by the payment module)
  affiliatedId int(10) unsigned NOT NULL DEFAULT 0,
  active tinyint(1) unsigned NOT NULL DEFAULT 1,
  ban tinyint(1) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (profileId),
  FOREIGN KEY (groupId) REFERENCES ph7_memberships(groupId),
  UNIQUE KEY (username),
  UNIQUE KEY (email),
  KEY birthDate (birthDate)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=1;
```

**Key columns for moderation:**
- `active` — account activation (1=active, 0=inactive)
- `ban` — ban status (1=blocked, 0=not blocked)
- `groupId` — FK to `ph7_memberships` (default=2, which is "Visitor")
- `approvedAvatar` — avatar approval status (1=approved, 0=pending)
- `userStatus` — online status enum (0=Offline, 1=Online, 2=Busy, 3=Away)

**NOTABLE ABSENCES:** There is no `role`, `is_moderator`, `is_regulator`, or `is_admin` column in this table. The only authorization mechanism is `groupId` (which maps to membership tiers) and `ban`.

---

## 2. `ph7_report` — Full CREATE TABLE

Source: `_install/data/sql/MySQL/pH7_Core.sql` lines 937–950

```sql
CREATE TABLE IF NOT EXISTS ph7_report (
  reportId smallint(4) unsigned NOT NULL AUTO_INCREMENT,
  reporterId int(10) unsigned DEFAULT NULL,
  spammerId int(10) unsigned DEFAULT NULL,
  dateTime datetime DEFAULT NULL,
  contentType enum('user', 'avatar', 'mail', 'comment', 'picture', 'video', 'forum', 'note') NOT NULL DEFAULT 'user',
  description varchar(191) DEFAULT NULL,
  url varchar(191) DEFAULT NULL,
  PRIMARY KEY (reportId),
  FOREIGN KEY (reporterId) REFERENCES ph7_members(profileId),
  FOREIGN KEY (spammerId) REFERENCES ph7_members(profileId)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=1;
```

**PostgreSQL variant** (`_install/data/sql/PostgreSQL/pH7_Core.sql` lines 1094–1105):
- `reportId` uses `smallint check (reportId > 0) NOT NULL DEFAULT NEXTVAL ('ph7_report_seq')`
- `dateTime` uses `timestamp(0)` instead of `datetime`
- `contentType` enum includes `'photo'` instead of `'picture'` (value difference)
- `description` and `url` use `varchar(255)` instead of `varchar(191)`

**Key observation:** The `ph7_report` table has no `status` or `resolved` column. Reports are stored but there is no workflow tracking (no "pending review", "approved", "dismissed" state). This is a significant gap for a moderation system.

**No migration SQL files exist** — only the main `pH7_Core.sql` files for MySQL and PostgreSQL.

---

## 3. `ph7_memberships` — Full CREATE TABLE

Source: `_install/data/sql/MySQL/pH7_Core.sql` lines 57–76

```sql
CREATE TABLE IF NOT EXISTS ph7_memberships (
  groupId tinyint(2) unsigned NOT NULL AUTO_INCREMENT,
  name varchar(64) NOT NULL DEFAULT '',
  description varchar(191) NOT NULL,
  permissions text NOT NULL,
  price decimal(10,2) unsigned NOT NULL,
  expirationDays smallint(4) unsigned NOT NULL,
  enable enum('1','0') DEFAULT '1',
  PRIMARY KEY (groupId)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=1;
```

**Columns:**
| Column | Type | Nullable | Default |
|--------|------|----------|---------|
| groupId | tinyint(2) unsigned | NOT NULL | AUTO_INCREMENT |
| name | varchar(64) | NOT NULL | '' |
| description | varchar(191) | NOT NULL | (none) |
| permissions | text | NOT NULL | (none) |
| price | decimal(10,2) unsigned | NOT NULL | (none) |
| expirationDays | smallint(4) unsigned | NOT NULL | (none) |
| enable | enum('1','0') | DEFAULT | '1' |

**`permissions` column:** Contains a **serialized PHP array** (PHP `serialize()` format). The array has 21 keys that are permission flags:
- `quick_search_profiles`, `advanced_search_profiles`, `read_mails`, `send_mails`, `view_pictures`, `upload_pictures`, `view_videos`, `upload_videos`, `instant_messaging`, `chat`, `hot_or_not`, `love_calculator`, `read_notes`, `write_notes`, `read_blog_posts`, `view_comments`, `write_comments`, `forum_access`, `create_forum_topics`, `answer_forum_topics`, `member_site_access`

Each value is `'1'` (allowed) or `'0'` (denied). The Visitor group has `member_site_access = '0'` and several write permissions disabled. The Regular (Free) group has all permissions set to `'1'`.

---

## 4. Moderation-Related Tables

**No `ph7_moderation`, `ph7_moderator`, or similar tables exist** in the database schema. The following was confirmed:
- `grep -i "ph7_moderat"` returned no results in `pH7_Core.sql` (MySQL or PostgreSQL)
- `grep -i "CREATE TABLE"` list shows no moderation tables
- No migration SQL files exist (only `pH7_Core.sql` for MySQL and PostgreSQL)

**However, there IS a `ModeratorController`** in the admin123 module:
- `_protected/app/system/modules/admin123/controllers/ModeratorController.php` (720 lines)
- It handles moderation of **content** (pictures, videos, avatars, backgrounds) but NOT user moderation
- Uses `ModeratorModel` (extends `ModeratorCoreModel`) with methods like `approvedAvatar()`, `approvedPicture()`, `approvedVideo()`, etc.
- All moderation actions use UPDATE queries on existing tables (e.g., `UPDATE ph7_members SET approvedAvatar = :status WHERE profileId = :profileId`)

**Existing moderation-related code in admin123:**
- `ModeratorController.php` — content moderation (approve/disapprove/delete pictures, videos, avatars, backgrounds)
- `UserController.php` (admin123) — user registration moderation (`approve()`, `disapprove()`, `moderateRegistration()`)
- `AdminModel.php` — `deleteAvatar()`, `deleteBackground()` methods
- `ModeratorModel.php` — `approvedAvatar()`, `approvedBackground()`, `approvedPicture()`, `approvedVideo()`, etc.

---

## 5. `ph7_admins` — Full CREATE TABLE

Source: `_install/data/sql/MySQL/pH7_Core.sql` lines 33–56

```sql
CREATE TABLE IF NOT EXISTS ph7_admins (
  profileId tinyint(3) unsigned NOT NULL AUTO_INCREMENT,
  username varchar(40) NOT NULL,
  password varchar(120) NOT NULL,
  email varchar(120) NOT NULL,
  firstName varchar(50) DEFAULT NULL,
  lastName varchar(50) DEFAULT NULL,
  sex enum('male','female') NOT NULL DEFAULT 'male',
  lang varchar(5) NOT NULL DEFAULT 'en_US',
  timeZone varchar(6) NOT NULL DEFAULT '-6',
  joinDate datetime DEFAULT NULL,
  lastActivity datetime DEFAULT NULL,
  lastEdit datetime DEFAULT NULL,
  ban enum('0','1') DEFAULT '0',
  ip varchar(45) NOT NULL DEFAULT '127.0.0.1',
  isTwoFactorAuth enum('1','0') DEFAULT '0',
  twoFactorAuthSecret varchar(40) DEFAULT NULL,
  hashValidation varchar(40) DEFAULT NULL,
  PRIMARY KEY (profileId),
  UNIQUE KEY username (username),
  UNIQUE KEY email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=1;
```

**Comparison with `ph7_members`:**
- `ph7_admins` uses `tinyint(3) unsigned` for `profileId` (smaller range than `ph7_members`'s `int(10) unsigned`)
- `ph7_admins` has no `groupId`, `birthDate`, `matchSex`, `bankAccount`, `avatar`, `approvedAvatar`, `featured`, `hashValidation` (wait — it does have `hashValidation`), `views`, `votes`, `score`, `credits`, `affiliatedId`, `active` (has `ban` instead)
- `ph7_admins` has `ban` as `enum('0','1')` (string) while `ph7_members` has `ban` as `tinyint(1) unsigned` (integer)
- `ph7_admins` has `timeZone` and `isTwoFactorAuth` which `ph7_members` also has but in different types
- `ph7_admins` has NO `role` or `is_regulator` column either

---

## 6. UserModel — Interaction with ph7_members

**File:** `_protected/app/system/modules/user/models/UserModel.php` (74 lines)
**Parent:** `UserCoreModel` at `_protected/app/system/core/models/UserCoreModel.php` (1709 lines)

### UserModel.php — What it does:
- `join(array $aData)` — Inserts a new user via SQL query files in `query/` directory
  - Reads: `email`, `username`, `password`, `first_name`, `reference`, `is_active`, `ip`, `hash_validation`, `current_date`, `affiliated_id`
  - Writes to `ph7_members` table
  - Also inserts into `ph7_members_info`, `ph7_members_privacy`, `ph7_members_notifications`
  - Calls `updateMembership()` to set the `groupId`

### UserCoreModel.php — Key methods that interact with ph7_members:

**`add(array $aData)` (line 710):**
Inserts into `ph7_members` with columns:
`email, username, password, firstName, lastName, sex, matchSex, birthDate, active, lang, ip, hashValidation, joinDate, lastActivity`

**`readProfile($iProfileId, $sTable = DbTableName::MEMBER)` (line 167):**
`SELECT * FROM ph7_members WHERE profileId = :profileId LIMIT 1` *(note: there's a missing space before WHERE in the code)*

**`updateProfile($sSection, $sValue, $iProfileId, $sTable = DbTableName::MEMBER)` (line 235):**
Generic ORM update: `UPDATE {table} SET {section} = :value WHERE profileId = :profileId`

**`getProfiles(...)` (line 1099):**
Joins `ph7_members` with `ph7_members_privacy` and `ph7_members_info`. Filters by `(ban = 0)`, `groupId <> visitor/pending`, `username <> ghost`. Returns all member fields plus joined privacy/info data.

**`setAvatar($iProfileId, $sAvatar, $iApproved)` (line 833):**
`UPDATE ph7_members SET avatar = :avatar, approvedAvatar = :approved WHERE profileId = :profileId LIMIT 1`

**`approve($iProfileId, $iStatus, $sTable = DbTableName::MEMBER)` (line 649):**
`UPDATE ph7_members SET active = :status WHERE profileId = :profileId`

**`updateMembership($iNewGroupId, $iProfileId, $sDateTime)` (line 1551):**
`UPDATE ph7_members SET groupId = :groupId[, membershipDate = :dateTime] WHERE profileId = :profileId`

**`ban(...)` (AdminModel line 115):**
`UPDATE ph7_members SET ban = :ban WHERE profileId = :profileId`

**Fields read from ph7_members by the OAuth2 UserController:**
`profileId, username, email, firstName, lastName, sex, matchSex, avatar, country, city, description, joinDate, lastActivity, birthDate, approvedAvatar`

---

## 7. UserController (OAuth2) — Avatar Upload and Profile Update

**File:** `_protected/app/system/modules/oauth2/controllers/UserController.php` (587 lines)

### Key Methods:

**`me()` (line 30) — GET /oauth2/user/me:**
Reads user profile via `$this->oUserModel->readProfile()`. Returns JSON with: `profile_id`, `username`, `email`, `first_name`, `last_name`, `sex`, `match_sex`, `avatar`, `country`, `city`, `description`, `join_date`, `last_activity`.

**`updateMe()` (line 66) — PUT /oauth2/user/update:**
Allows updating `firstName`, `lastName`, `description`, `sex`, `matchSex`. Calls `$this->oUserModel->updateProfile((int) $sUserId, $aUpdateData)`.

**`updateProfile()` (line 377) — PUT /oauth2/user/update-profile (session-based):**
Session-based alternative to `updateMe()`. Same allowed fields. Routes `description` to `ph7_members_info` table, all others to `ph7_members`. Updates session data for `firstName` and `sex`.

**`updateAvatar()` (line 469) — POST /oauth2/user/update-avatar:**
1. Validates session auth
2. Checks `$_FILES['avatar']` upload
3. Gets `$iApproved` based on `avatarManualApproval` config (or auto-approves in debug mode)
4. Calls `$oUserCore->setAvatar($iProfileId, $sUsername, $_FILES['avatar']['tmp_name'], $iApproved)`
5. `UserCore::setAvatar()` (line 129 of UserCore.php):
   - Validates image file type
   - Creates 7 resized variants (sizes: AVATAR2_SIZE through AVATAR7_SIZE)
   - Applies watermark text if configured
   - Saves files to `PH7_PATH_PUBLIC_DATA_SYS_MOD . 'user/avatar/img/' . $sUsername`
   - Calls `UserCoreModel::setAvatar()` which does `UPDATE ph7_members SET avatar = :avatar, approvedAvatar = :approved WHERE profileId = :profileId LIMIT 1`
   - Filename is always 1 character + random extension

**`profile()` (line 319) — GET /oauth2/user/profile (session-based):**
Returns full profile including age calculation, description from `ph7_members_info`, and avatar URL construction.

**`register()` (line 168) — POST /oauth2/user/register:**
Full registration flow with email/username/password validation, age verification, flood check, then calls `$this->oUserModel->add($aUserData)`.

**`users()` (line 143) — GET /oauth2/users:**
Returns paginated user list via `$this->oUserModel->getProfiles()`.

---

## 8. `role` and `is_regulator` Columns

**NO `role` column exists in any database table.**
**NO `is_regulator` column exists in any database table.**

This was confirmed by:
1. Searching all `CREATE TABLE` statements in both MySQL and PostgreSQL `pH7_Core.sql` — no `role` or `is_regulator` column found
2. Searching the entire `_protected/` PHP codebase for `is_regulator` — zero results (aside from unrelated HTML `role` attributes like `role="banner"`, `role="button"`, etc.)
3. Searching for `is_moderator` in PHP — zero results
4. The `ph7_admins` table has no role column — it's a flat admin table with `ban` as the only authorization flag
5. The `ph7_members` table uses `groupId` (FK to `ph7_memberships`) for authorization — there's no separate role concept

**Current authorization model:**
- Members are distinguished by `groupId` (membership tier: Visitor=1, Pending=2, Regular=3, Platinum=4, Silver=5, Gold=6)
- Admins are in a separate `ph7_admins` table with `ban` flag
- There is **no concept of a "moderator" role** that sits between regular users and admins
- The `permissions` column in `ph7_memberships` is a serialized PHP array of feature flags, not role-based permissions
- Admin module `admin123` has a `ModeratorController` for content moderation, but it's a standalone admin panel module that uses the existing `Admin` session/auth — not a role-based system

---

## Summary of Gaps for Moderator Admin System

1. **No `ph7_moderator` table** — no way to track individual moderators
2. **No `role` column** on `ph7_members` or `ph7_admins` — no role-based access control
3. **No `is_regulator` column** — no regulatory/moderator flag on user accounts
4. **`ph7_report` has no `status` column** — reports are created but never tracked through a workflow
5. **`ph7_report` has no `moderatorId` column** — no assignment of reports to moderators
6. **No moderation log table** — no audit trail of moderator actions
7. **No ban reason or duration** — `ph7_members.ban` is a boolean, not structured
8. **No suspension mechanism** — only `ban` (hard block) and `active` (activation toggle)
9. **`ph7_memberships.permissions`** is a serialized PHP array — not a proper role/permission system
10. **Admin123 module** has content moderation but no user moderation dashboard in the OAuth2 API layer
