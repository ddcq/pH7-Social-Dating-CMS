# AGENTS.md - pH7Builder / ddSeekYou Agent Guide

## Project Overview

pH7Builder (pH7CMS) — PHP social dating/social networking CMS. Custom MVC framework (not Laravel/Symfony).

**Brand**: ddSeekYou (senior dating site, French market).

**Architecture**: Two-tier — Astro static frontend (`_frontend/` → builds to `_static/`) + PHP REST API backend (`_protected/`). The frontend is a vanilla JS + UmbrellaJS SPA-like experience; the PHP backend handles all data, auth, and business logic via OAuth2 session-based API endpoints.

## Key Commands

```bash
# ── Backend (PHP) ─────────────────────────────────────────────
composer install              # Install PHP deps (vendor in _protected/vendor/)
composer test                 # Run unit tests (fast, no DB)
composer analyse              # PHPStan level 0
vendor/bin/phpcs --standard=phpcs.xml.dist  # Code style (PSR2)
php-cs-fixer fix --config=.php_cs.dist     # Auto-fix style

# ── Frontend (Astro) ──────────────────────────────────────────
cd _frontend && npm install   # Install JS deps
npm run dev                   # Astro dev server (localhost:4321)
npm run build                 # Build to _static/

# ── Full dev stack ────────────────────────────────────────────
npm run dev:all               # Starts PHP backend + Astro frontend concurrently
# Or manually:
bash _tools/dev-server.sh     # PHP :8080 + MySQL, then npm run dev in _frontend/
```

## Critical Directory Layout

```
/                               # Project root
├── _frontend/                  # Astro frontend SOURCE (new architecture)
│   ├── src/
│   │   ├── layouts/base.astro  # Root HTML layout (head, body, lucide init)
│   │   ├── components/         # Shared components (navbar, footer)
│   │   ├── pages/              # Route pages (Astro → static HTML)
│   │   │   ├── index.astro     # Landing page
│   │   │   ├── login.astro     # Login form
│   │   │   ├── signup.astro    # Registration form
│   │   │   ├── profile.astro   # User profile (view + edit)
│   │   │   ├── browse.astro    # Browse/search users
│   │   │   ├── mail.astro      # Messaging
│   │   │   ├── hot-or-not.astro# Hot or Not game
│   │   │   ├── photo-gallery.astro
│   │   │   ├── add-album.astro
│   │   │   └── profile-view/[id].astro  # Dynamic route
│   │   ├── lib/                # Client-side JS utilities
│   │   │   ├── api.js          # apiFetch/apiGet/apiPost/apiPut/apiPostForm
│   │   │   ├── dom.js          # $, show, hide, timeAgo, formatDate, etc.
│   │   │   ├── pagination.js   # renderPagination() helper
│   │   │   └── scroll-reveal.js# IntersectionObserver scroll animations
│   │   └── css/                # Custom CSS (animations, navbar, chat, etc.)
│   ├── astro.config.mjs        # Astro config (outDir: ../_static, Vite proxy)
│   ├── tailwind.config.mjs     # TailwindCSS + DaisyUI valentine theme
│   └── package.json            # npm deps (astro, tailwindcss, daisyui, umbrellajs)
│
├── _static/                    # BUILD OUTPUT (Astro compiles here)
│   ├── *.html                  # Static HTML pages
│   ├── _astro/                 # Compiled CSS + hashed assets
│   ├── components/             # Legacy Lit web components (still present)
│   ├── css/                    # CSS files (valentine, navbar, animations, etc.)
│   └── img/                    # Static images
│
├── _protected/                 # PHP backend (KEEP PRIVATE — .htaccess protected)
│   ├── app/
│   │   ├── Bootstrap.php       # Entry point (singleton)
│   │   ├── configs/
│   │   │   ├── routes/en.xml   # URL → module/controller/action routing
│   │   │   └── config.ini      # DB settings, site config (gitignored)
│   │   ├── modules/            # Custom modules (only helloworld/)
│   │   └── system/             # 37 system modules
│   │       ├── oauth2/         # ★ PRIMARY API — session-based auth
│   │       │   ├── controllers/
│   │       │   │   ├── UserController.php        # register, profile, update, avatar
│   │       │   │   ├── BrowseController.php      # browse users
│   │       │   │   ├── MailController.php        # messaging
│   │       │   │   ├── HotornotController.php    # hot or not
│   │       │   │   ├── PhotogalleryController.php# photo gallery
│   │       │   │   ├── ProfileviewController.php# view user profiles
│   │       │   │   └── MainController.php        # login, logout, ping, token
│   │       │   ├── models/
│   │       │   ├── entities/
│   │       │   └── config/Permission.php
│   │       ├── api/            # Legacy API (requires API key)
│   │       ├── user/           # Legacy user module (signup multi-step HTML)
│   │       └── [35 others]     # admin, blog, chat, comment, forum, mail, etc.
│   ├── framework/              # pH7Framework — custom MVC framework (48 packages)
│   ├── vendor/                 # Composer deps (NOT at project root!)
│   └── data/                   # Cache, logs, backups, uploads
│
├── router.php                  # PHP dev server router (static + pH7CMS)
├── index.php                   # Main entry point (defines PH7, loads Bootstrap)
├── .htaccess                   # Apache mod_rewrite rules
│
├── _tests/Unit/                # PHPUnit tests
├── _tools/                     # Dev scripts, CLI tools
├── docs/                       # Project documentation
│   ├── architecture.md         # System architecture overview
│   ├── frontend.md             # Frontend architecture details
│   ├── api.md                  # OAuth2 API reference
│   ├── dev-workflow.md         # Dev environment setup guide
│   └── adr/                    # Architecture Decision Records
├── DESIGN-SYSTEM.md            # UI design system (colors, components, patterns)
└── composer.json               # PHP project config
```

## How the Frontend ↔ Backend Connect

1. **Astro dev server** runs on `localhost:4321`
2. **PHP backend** runs on `localhost:8080` (via `router.php`)
3. **Vite proxy** in `astro.config.mjs` forwards `/api/*` and `/oauth2/*` to `:8080`
4. Frontend JS calls `apiPost('/oauth2/user/register', {...})` → proxied to PHP
5. PHP uses **session cookies** for auth (no Bearer tokens needed for web use)
6. On 401 response, `api.js` auto-redirects to `/login`

## Non-Obvious Facts

- **Vendor dir**: `_protected/vendor/` (not `vendor/`). Binary dir: `_protected/vendor/bin/`
- **Two navbars**: `navbar.astro` renders differently based on `landing` prop (landing page = glass navbar with pill animation; app pages = simple sticky nav)
- **UmbrellaJS**: Used as a lightweight jQuery alternative. DOM queries use `u(selector)` — important: elements are in `.nodes` array, NOT `.elements`. Use `.first()` to get first DOM node, `.nodes` for the array.
- **Session auth**: OAuth2 module creates PHP sessions on login/register. All `/oauth2/*` endpoints (except register/login) require an active session.
- **router.php**: Dev server router that serves static Astro pages from `_static/` AND routes API requests to `index.php` (pH7CMS). Simulates Apache mod_rewrite.
- **Astro output**: `outDir: '../_static'` — builds directly into the same directory nginx serves. Format: `file` (one HTML per page, no trailing slashes).
- **Legacy Lit components**: `_static/components/*.js` are old Lit web components. Being replaced by Astro pages + vanilla JS.
- **PH7 constant**: Must be `defined('PH7')` for access control — PHP app code checks this.
- **Composer post-install**: Runs `composer install` in `_install/` AND copies Bootstrap CSS/JS to `static/`.
- **Autoloading**: PSR-4 — `PH7\Cli\` → `_tools/cli`, `PH7\Test\` → `_tests`.

## Code Style Requirements

### PHP Backend
- PSR-2 standard (phpcs)
- PHPStan level 0 (lenient baseline)
- PHP CS Fixer: PSR2 + Symfony rules, `strict_comparison=true`, `yoda_style=false`
- Hungarian notation: `$o` objects, `$s` strings, `$m` mixed, `$a` arrays, `$i` integers, `$b` booleans

### Frontend (JS/Astro)
- Vanilla JS (no framework, no TypeScript)
- TailwindCSS utility classes (no custom CSS unless necessary)
- DaisyUI components where applicable
- Lucide icons via CDN (`data-lucide="icon-name"`)
- UmbrellaJS for DOM manipulation (not jQuery)
- All client-side JS goes in `<script>` tags inside `.astro` files (Astro handles bundling)

## API Reference (Quick)

All endpoints are session-authenticated (cookie-based). See `docs/api.md` for full reference.

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/oauth2/user/register` | Create account (auto-login) |
| POST | `/oauth2/login` | Login (creates session) |
| GET | `/oauth2/logout` | Logout (destroys session) |
| GET | `/oauth2/user/profile` | Get current user profile |
| PUT | `/oauth2/user/update-profile` | Update profile fields |
| POST | `/oauth2/user/update-avatar` | Upload avatar (multipart) |
| GET | `/oauth2/browse` | Browse/search users |
| GET | `/oauth2/user/view/{id}` | View a user's profile |
| POST | `/oauth2/user/view/{id}/friend` | Send friend request |
| POST | `/oauth2/user/view/{id}/like` | Like a user |
| GET | `/oauth2/mail/conversations` | List conversations |
| GET | `/oauth2/mail/conversation/{id}` | Get conversation messages |
| POST | `/oauth2/mail/compose` | Send message |
| GET | `/oauth2/mail/unread-count` | Get unread message count |
| GET | `/oauth2/hotornot` | Get random profile to rate |
| POST | `/oauth2/hotornot/vote` | Submit a vote |
| GET | `/api/photo-gallery` | Browse photos |
| POST | `/api/photo-gallery/create` | Upload photo |
| GET | `/oauth2/ping` | Health check |

## Testing Notes

- All tests in `_tests/Unit/` (not `_tests/Integration/`)
- Test bootstrap creates temporary `config.ini` from fixtures, deletes on shutdown
- PHPUnit uses `processIsolation="true"` — each test in separate PHP process
- Some tests excluded from CI: API controllers, field validation, CORS, geo map, YouTube, video providers
- Test suites: "pH7Builder Protected CI" (safe for CI) vs "pH7Builder Integration" (needs DB/HTTP/API keys)

## Common Pitfalls

- Don't rename `_protected/` — CLI installer and autoloader depend on it
- Don't access `.elements` on UmbrellaJS instances — use `.nodes` or `.first()`
- Frontend field names: `match_sex` and `birth_date` (snake_case), NOT `matchSex`/`birthDate`
- PHP `router.php` must be used as dev server entry point (not raw `php -S`) — it simulates mod_rewrite
- Astro build overwrites `_static/` — don't put hand-edited files there
- `composer install` fails if PHP < 8.2 or missing extensions (curl, dom, exif, gd, mbstring, pdo_mysql, zip)

## Agent Skills

### Issue Tracker
GitHub issues, managed via `gh` CLI. See `docs/agents/issue-tracker.md`.

### Domain Docs
Single-context layout. See `docs/agents/domain.md`.

### Architecture Docs
- `docs/architecture.md` — full system architecture
- `docs/frontend.md` — Astro frontend details
- `docs/api.md` — OAuth2 API reference
- `docs/dev-workflow.md` — dev environment setup
