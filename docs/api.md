# API Reference — AI Reference

## Auth Model

All endpoints use **PHP session cookies** (`PHPSESSID`). No Bearer tokens for web use.

- `POST /oauth2/login` → creates session, sets cookie
- `GET /oauth2/logout` → destroys session
- `POST /oauth2/user/register` → creates user + auto-creates session
- All other `/oauth2/*` endpoints require active session → 401 if not logged in

Frontend sends `credentials: 'same-origin'` with every fetch. On 401, `api.js` auto-redirects to `/login`.

## Response Format

Always JSON. Three patterns:

| Pattern | Usage |
|---------|-------|
| `{"status": "success", ...fields}` | Success with data |
| `{"status": "failed", "msg": "..."}` | Validation/business error |
| `{"status": "error", "message": "..."}` | Server error |

**Inconsistency**: `msg` vs `message`. Frontend should check: `data?.msg || data?.message`.

## Endpoints

### Auth

#### `POST /oauth2/user/register`
**Controller**: `UserController::register()` → `_protected/app/system/modules/oauth2/controllers/UserController.php:168`

**Request body** (JSON):
```json
{
  "email": "user@example.fr",        // required, validated format
  "username": "jean62",              // required, 3-50 chars, alphanumeric+_- 
  "password": "secret123",           // required, min/max from DB config
  "sex": "male",                     // required: "male" | "female" | "couple"
  "match_sex": ["female"],           // required: array, at least one, same values
  "birth_date": "1962-03-15"         // required: YYYY-MM-DD, age 18-120
}
```

**Response 200**:
```json
{"status": "success", "profile_id": 42, "username": "jean62", "redirect_url": "/browse"}
```

**Error responses**: 400 (validation), 409 (email exists), 429 (rate limit), 500 (DB error)

---

#### `POST /oauth2/login`
**Controller**: `MainController::login()` → `_protected/app/system/modules/oauth2/controllers/MainController.php:213`

**Request body** (JSON):
```json
{
  "email": "user@example.fr",    // required
  "password": "secret123"        // required
}
```

**Response 200**:
```json
{"status": "success", "msg": "Login successful.", "profile_id": 42, "username": "jean62"}
```

**Error responses**: 400 (missing fields), 401 (bad credentials), 404 (profile not found)

---

#### `GET /oauth2/logout`
**Controller**: `MainController::logout()` → `_protected/app/system/modules/oauth2/controllers/MainController.php:130`

**Request**: None (session cookie sent)
**Response 200**: `{"status": "success", "msg": "Logged out successfully."}`

---

### User Profile

#### `GET /oauth2/user/profile`
**Controller**: `UserController::profile()` → `_protected/app/system/modules/oauth2/controllers/UserController.php`

**Request**: None (session)
**Response 200**:
```json
{
  "profile_id": 42,
  "username": "jean62",
  "email": "user@example.fr",
  "first_name": "jean",
  "last_name": "",
  "sex": "male",
  "match_sex": "female",
  "birth_date": "1962-03-15",
  "age": 64,
  "avatar_url": "/_protected/data/system/modules/user/avatar/42/avatar.jpg",
  "country": "FR",
  "city": "Paris",
  "description": "",
  "join_date": "2024-01-15 10:30:00",
  "last_activity": "2024-06-20 14:22:00"
}
```

---

#### `PUT /oauth2/user/update-profile`
**Controller**: `UserController::updateProfile()` → `_protected/app/system/modules/oauth2/controllers/UserController.php`

**Request body** (JSON, all fields optional):
```json
{
  "firstName": "Jean",
  "lastName": "Dupont",
  "description": "Bonjour à tous",
  "sex": "male",
  "matchSex": ["female", "couple"]    // NOTE: camelCase here, not snake_case!
}
```

**Response 200**:
```json
{
  "status": "success",
  "profile_id": 42,
  "first_name": "Jean",
  "last_name": "Dupont",
  "sex": "male",
  "match_sex": "female,couple",
  "description": "Bonjour à tous"
}
```

---

#### `POST /oauth2/user/update-avatar`
**Controller**: `UserController::updateAvatar()` → `_protected/app/system/modules/oauth2/controllers/UserController.php`

**Request**: `multipart/form-data` with field `avatar` (file)
**Response 200**: `{"status": "success", "avatar_url": "...", "approved": 1}`
**Error**: 400 (no file, invalid type)

---

### Browse

#### `GET /oauth2/browse`
**Controller**: `BrowseController::index()` → `_protected/app/system/modules/oauth2/controllers/BrowseController.php`

**Query params** (all optional):
```
?keyword=pierre&sex[]=male&sex[]=female&min_age=25&max_age=65
&country=FR&city=Paris&online=1&avatar=1&order=last_activity&sort=DESC
&page=1
```

**Response 200**:
```json
{
  "status": "success",
  "total": 150,
  "total_pages": 3,
  "current_page": 1,
  "per_page": 52,
  "users": [
    {
      "profile_id": 42,
      "username": "jean62",
      "first_name": "Jean",
      "last_name": "",
      "sex": "male",
      "match_sex": "female",
      "birth_date": "1962-03-15",
      "age": 64,
      "country": "FR",
      "city": "Paris",
      "avatar_url": "...",
      "join_date": "...",
      "last_activity": "...",
      "is_online": true
    }
  ]
}
```

---

### Profile View

#### `GET /oauth2/user/view/{id}`
**Controller**: `ProfileviewController::view()` → `_protected/app/system/modules/oauth2/controllers/ProfileviewController.php`

**Response 200** (large object, includes all profile fields + social data):
```json
{
  "status": "success",
  "is_logged": true,
  "is_own_profile": false,
  "profile_id": 42,
  "username": "jean62",
  "first_name": "Jean",
  "sex": "male",
  "age": 64,
  "avatar_url": "...",
  "is_online": true,
  "country": "FR",
  "country_label": "France",
  "city": "Paris",
  "description": "...",
  "friend_status": "none",     // "none" | "pending" | "approved"
  "mail_link": "/mail?to=jean62",
  "views": 120
}
```

---

#### `POST /oauth2/user/view/{id}/friend?act=add`
**Controller**: `ProfileviewController::friend()`
**Query param**: `act` = `add` or `delete`
**Response 200**: `{"status": "success", "friend_status": "pending"}`

---

#### `POST /oauth2/user/view/{id}/like`
**Controller**: `ProfileviewController::like()`
**Response 200**: `{"status": "success", "votes": 5}`

---

### Mail

#### `GET /oauth2/mail/conversations`
**Controller**: `MailController::conversations()`
**Response 200**:
```json
{
  "status": "success",
  "data": [
    {
      "profile_id": 42,
      "username": "jean62",
      "first_name": "Jean",
      "last_message": "Salut!",
      "last_date": "2024-06-20 14:22:00",
      "last_message_id": 100,
      "is_unread": 1,
      "needs_reply": 0,
      "avatar_url": "..."
    }
  ]
}
```

---

#### `GET /oauth2/mail/conversation/{userId}`
**Response 200**:
```json
{
  "status": "success",
  "data": {
    "profile_id": 42,
    "username": "jean62",
    "first_name": "Jean",
    "avatar_url": "...",
    "messages": [
      {
        "message_id": 100,
        "sender_id": 10,
        "message": "Bonjour!",
        "send_date": "2024-06-20 14:22:00",
        "is_read": 1
      }
    ]
  }
}
```

---

#### `POST /oauth2/mail/compose`
**Request body** (JSON):
```json
{
  "recipient": "jean62",         // required: username
  "title": "Bonjour",            // required: truncated to 30 chars
  "message": "Salut Jean!"       // required
}
```
**Response 200**: `{"status": "success", "message": "Message sent successfully.", "message_id": 101}`

---

#### `GET /oauth2/mail/unread-count`
**Response 200**: `{"status": "success", "count": 3}`

---

#### `GET /oauth2/mail/inbox?page=1&search=`
**Response 200**:
```json
{
  "status": "success",
  "data": [
    {
      "message_id": 100,
      "sender_id": 42,
      "recipient_id": 10,
      "username": "jean62",
      "first_name": "Jean",
      "title": "Bonjour",
      "send_date": "...",
      "status": 1,
      "is_unread": true,
      "is_outbox": false,
      "avatar_url": "..."
    }
  ],
  "pagination": {"page": 1, "per_page": 10, "total": 25, "pages": 3}
}
```

`GET /oauth2/mail/outbox` and `GET /oauth2/mail/trash` return same structure.

---

#### `POST /oauth2/mail/{id}/trash` / `restore` / `delete`
**Response 200**: `{"status": "success", "message": "Message trashed/restored/deleted successfully."}`

---

### Hot or Not

#### `GET /oauth2/hotornot`
**Response 200** (has profiles):
```json
{
  "status": "success",
  "is_logged": true,
  "profile_id": 42,
  "username": "jean62",
  "first_name": "Jean",
  "sex": "male",
  "age": 64,
  "avatar_url": "...",
  "score": 3.7,
  "votes": 45
}
```
**Response 200** (empty):
```json
{"status": "empty", "message": "No more profiles...", "is_logged": true}
```

---

#### `POST /oauth2/hotornot/vote`
**Request body** (JSON):
```json
{
  "id": 42,        // required: profile ID
  "score": 1       // required: 1 = hot, 0 = not
}
```
**Response 200**: `{"status": "success", "score": 3.8, "votes": 46}`

---

### Photo Gallery

#### `GET /api/photo-gallery?search=&order=createdDate&page=1`
**Response 200**:
```json
{
  "status": "success",
  "total": 30,
  "total_pages": 3,
  "current_page": 1,
  "per_page": 12,
  "albums": [
    {
      "albumId": 1,
      "name": "Vacances",
      "description": "...",
      "thumb_url": "...",
      "username": "jean62",
      "firstName": "Jean",
      "profileId": 42,
      "views": 10,
      "createdDate": "2024-06-01"
    }
  ]
}
```

---

#### `POST /api/photo-gallery/create`
**Request**: `multipart/form-data` with fields: `name` (required), `description` (optional), `album` (file, required)
**Response 200**: `{"status": "success", "message": "Album created successfully", "albumId": 5}`

---

### Misc

#### `GET /oauth2/ping`
**Response 200**: `{"return": "OAuth2 Pong"}`

#### `GET /oauth2/user/random-avatar/{username}`
**Response**: Raw image (`image/jpeg`) or SVG fallback. No JSON.
