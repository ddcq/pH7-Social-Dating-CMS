# Architecture — AI Reference

## System Shape

Two independent systems connected by HTTP:

1. **Frontend**: Astro static site generator → builds HTML to `_static/`
2. **Backend**: PHP MVC app serving REST API + legacy HTML views

```
Frontend (_frontend/) ──astro build──→ _static/*.html
                                          │
Browser loads _static/browse.html         │
JS calls apiFetch('/oauth2/browse')       │
         │                                │
         ▼                                │
Vite proxy (:4321 → :8080)               │
         │                                │
router.php ──→ index.php ──→ Bootstrap   │
         │                                │
FrontController (en.xml routes)          │
         │                                │
OAuth2/controllers/*.php                 │
         │                                │
MySQL ←────┘                             │
         │                                │
JSON response ←──────────────────────────┘
         │
Browser JS renders DOM
```

## File Locations (What to Modify)

### Adding/Modifying a Frontend Page
- **Source**: `_frontend/src/pages/{name}.astro`
- **Layout**: `_frontend/src/layouts/base.astro` (root HTML shell)
- **Components**: `_frontend/src/components/{name}.astro`
- **Client JS helpers**: `_frontend/src/lib/api.js`, `dom.js`, `pagination.js`
- **CSS**: `_frontend/src/css/{name}.css`
- **Build output**: `_static/{name}.html`
- **Config**: `_frontend/astro.config.mjs` (proxy, outDir)

### Adding/Modifying a Backend API Endpoint
- **Controller**: `_protected/app/system/modules/oauth2/controllers/{Name}Controller.php`
- **Model**: `_protected/app/system/modules/oauth2/models/`
- **Entity**: `_protected/app/system/modules/oauth2/entities/`
- **Routes**: `_protected/app/configs/routes/en.xml` (XML route definitions)
- **Framework base**: `_protected/framework/` (do not modify)

### Adding/Modifying PHP Modules (Legacy)
- **Module dir**: `_protected/app/system/modules/{module-name}/`
- **Pattern**: controllers/, models/, entities/, views/, forms/, config/, lang/

## Routing Mechanics

### Frontend Routes (Astro)
File-based: `_frontend/src/pages/foo.astro` → `_static/foo.html` → served at `/foo`.

Exception: `_frontend/src/pages/profile-view/[id].astro` → `_static/profile-view.html` (dynamic, JS handles `id` from URL).

### Backend Routes (PHP)
`_protected/app/configs/routes/en.xml` maps URLs to controller actions:

```xml
<route url="oauth2/user/register" path="system/modules"
        module="oauth2" controller="user" action="register" />
```

This means: URL `/oauth2/user/register` → `PH7\UserController::register()` in module `oauth2`.

**Convention**: URL fragments map as `/{module}/{controller}/{action}`. The `path="system/modules"` is always the same prefix. Controller class = `PH7\ucfirst({controller})Controller`. Action = the public method name (case-insensitive via ReflectionMethod).

### Dev Server Routing (`router.php`)
`router.php` handles everything for `php -S :8080`:
1. Static Astro pages: maps `/browse` → `_static/browse.html`
2. Avatar images: serves from `_protected/data/system/modules/user/avatar/`
3. Everything else: forwards to `index.php` (pH7CMS)

**Important**: When adding a new Astro page, add its route to the `$staticRoutes` array in `router.php` (line ~34).

## Request/Response Pattern

### Frontend → Backend
```js
import { apiPost } from '../lib/api.js';
const data = await apiPost('/oauth2/user/register', { email, username });
// data is parsed JSON
// On 401 → auto-redirects to /login
// On error → throws Error with server message
```

All API calls use `credentials: 'same-origin'` (sends PHP session cookies). No Bearer tokens for web use.

### Backend Response Format
Always JSON. Common structures:

**Success**: `{"status": "success", "data": {...}}` or `{"status": "success", "field": "value"}`  
**Error**: `{"status": "failed", "msg": "Human-readable message"}`  
**Server error**: `{"status": "error", "message": "..."}`  

**Inconsistency**: Some use `msg`, others `message`. Frontend should check both:
```js
const msg = data?.msg || data?.message || 'Unknown error';
```

## Auth Model

- **Session-based**: PHP sessions via `session_start()`. Cookie name is `PHPSESSID`.
- **Login**: `POST /oauth2/login` → creates session → returns `{status: "success", profile_id, username}`
- **Logout**: `GET /oauth2/logout` → destroys session
- **Session check**: Most `/oauth2/*` endpoints call `UserCore::auth()` internally. If not logged in → returns 401.
- **No CSRF protection** on API endpoints (JSON body, session cookie).
- **Registration** (`POST /oauth2/user/register`) auto-creates session.

## Database

- **Config**: `_protected/app/configs/config.ini` (gitignored, created by installer)
- **Connection**: PDO, configured in config.ini
- **Models**: `_protected/app/system/modules/oauth2/models/` and `_protected/app/system/modules/*/models/`
- **Naming**: Tables use `{prefix}_` prefix (configurable). Common: `users`, `messages`, `photos`, `friends`.

## Key Classes

| Class | Location | Purpose |
|-------|----------|---------|
| `Bootstrap` | `_protected/app/Bootstrap.php` | Entry point, singleton |
| `FrontController` | `_protected/framework/Mvc/Router/FrontController.class.php` | Routes requests |
| `UserCore` | `_protected/framework/` | User model (auth, CRUD) |
| `UserCoreModel` | `_protected/app/system/modules/*/models/` | User data access |
| `GenderTypeUserCore` | `_protected/framework/` | Gender enum (male/female/couple) |
| `Controller` | `_protected/framework/Mvc/Controller/Controller.class.php` | Base controller |
| `AllowCors` | `_protected/framework/Api/AllowCors.php` | CORS headers |

## Adding a New Feature (Checklist)

### New API Endpoint
1. Add method to controller: `_protected/app/system/modules/oauth2/controllers/{Name}Controller.php`
2. Add route to: `_protected/app/configs/routes/en.xml`
3. Add model method if needed: `_protected/app/system/modules/oauth2/models/`
4. Frontend: add `apiGet/apiPost` call in `.astro` page script

### New Frontend Page
1. Create: `_frontend/src/pages/{name}.astro`
2. Add route to: `router.php` `$staticRoutes` array (for dev server)
3. Import `BaseLayout`, `Navbar`, `Footer`
4. Add `<script>` block for client-side JS
5. Run `npm run build` to compile to `_static/`
