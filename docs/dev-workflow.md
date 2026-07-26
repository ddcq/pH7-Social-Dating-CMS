# Dev Workflow — AI Reference

## Prerequisites

- PHP 8.2+ with extensions: curl, dom, exif, gd, mbstring, pdo_mysql, zip
- Node.js 18+ (for Astro)
- MySQL (via scoop on Windows: `scoop install mysql`)
- Composer

## Quick Start

```bash
# 1. Install PHP deps
composer install                    # Creates _protected/vendor/

# 2. Install frontend deps
cd _frontend && npm install         # Creates node_modules/

# 3. Start dev stack (MySQL + PHP :8080 + Astro :4321)
npm run dev:all                     # Uses concurrently

# OR start manually:
bash _tools/dev-server.sh           # MySQL + PHP :8080
# Then in another terminal:
cd _frontend && npm run dev         # Astro :4321
```

## Dev Server Architecture

```
:4321 (Astro)  ←── Browser loads pages here
    │
    ├── Static files: serves _frontend/src/ directly
    │
    └── /api/*, /oauth2/*  ──proxy──→  :8080 (PHP)
                                            │
                                            ├── router.php
                                            │   ├── /browse → _static/browse.html
                                            │   └── /* → index.php (pH7CMS)
                                            │
                                            └── MySQL :3306
```

## Commands Reference

### PHP Backend
```bash
composer install                    # Install deps
composer test                       # Run unit tests
composer analyse                    # PHPStan level 0
vendor/bin/phpcs --standard=phpcs.xml.dist  # Code style check
php-cs-fixer fix --config=.php_cs.dist      # Auto-fix style
```

### Frontend (run from `_frontend/`)
```bash
npm install                         # Install JS deps
npm run dev                         # Astro dev server (:4321)
npm run build                       # Compile to _static/
npm run preview                     # Preview build output
npm run dev:all                     # PHP + Astro concurrently
```

### Dev Server
```bash
bash _tools/dev-server.sh           # Start MySQL + PHP :8080
bash _tools/php-webserver.sh        # PHP only (no router, no pH7CMS)
```

## File Editing Cheat Sheet

### I need to change a page's HTML/CSS
→ Edit `_frontend/src/pages/{name}.astro`
→ Run `npm run build` to compile
→ Output: `_static/{name}.html`

### I need to add client-side JS to a page
→ Add `<script>` block in `_frontend/src/pages/{name}.astro`
→ Import from `../lib/api.js` or `../lib/dom.js`
→ Astro bundles and hashes the script automatically

### I need to add/modify a CSS class
→ Add to `_frontend/src/css/valentine.css` (utilities) or `animations.css` (animations)
→ Import in `main.css` if new file
→ TailwindCSS scans `_frontend/src/**/*.{astro,html,js,ts}` and `_static/components/*.js`

### I need to add a new API endpoint
→ Add method to `_protected/app/system/modules/oauth2/controllers/{Name}Controller.php`
→ Add route to `_protected/app/configs/routes/en.xml`
→ Test: `curl -X POST http://localhost:8080/oauth2/{route} -H 'Content-Type: application/json' -d '{...}'`

### I need to add a new frontend page
→ Create `_frontend/src/pages/{name}.astro`
→ Add route to `router.php` `$staticRoutes` array (line ~34)
→ Run `npm run build`

### I need to change the navbar
→ Edit `_frontend/src/components/navbar.astro`
→ Two modes: `landing={true}` (glass) or `landing={false}` (sticky)

## Testing

### PHP Unit Tests
```bash
composer test                       # Fast, no DB needed
# Or: _protected/vendor/bin/phpunit
# CI suite: _protected/vendor/bin/phpunit --testsuite "pH7Builder Protected CI"
```

Tests in `_tests/Unit/`. Bootstrap creates temp `config.ini`, deletes on shutdown. Uses `processIsolation="true"`.

### Manual API Testing
```bash
# Register
curl -X POST http://localhost:8080/oauth2/user/register \
  -H 'Content-Type: application/json' \
  -d '{"email":"test@test.fr","username":"test42","password":"secret123","sex":"male","match_sex":["female"],"birth_date":"1990-01-15"}'

# Login (saves session cookie)
curl -c cookies.txt -X POST http://localhost:8080/oauth2/login \
  -H 'Content-Type: application/json' \
  -d '{"email":"test@test.fr","password":"secret123"}'

# Profile (uses session cookie)
curl -b cookies.txt http://localhost:8080/oauth2/user/profile

# Logout
curl -b cookies.txt http://localhost:8080/oauth2/logout
```

## Common Pitfalls

### UmbrellaJS `.elements` vs `.nodes`
**Wrong**: `u('#email').elements[0].value` → TypeError (elements is undefined)  
**Right**: `u('#email').first().value` or `u('#email').nodes[0].value`

### Field naming inconsistency
- `register` endpoint: `match_sex`, `birth_date` (snake_case)
- `updateProfile` endpoint: `matchSex`, `firstName` (camelCase)
- Always check controller code for exact field names

### Astro build overwrites `_static/`
Don't put hand-edited files in `_static/`. They will be deleted on `npm run build`.

### `router.php` needed for dev server
Don't use raw `php -S :8080`. Use `php -S :8080 router.php` or `bash _tools/dev-server.sh`. The router simulates Apache mod_rewrite.

### Composer vendor dir
Composer is run from project root but deps go to `_protected/vendor/`. Binary dir: `_protected/vendor/bin/`.

### PHP version
`composer install` fails if PHP < 8.2. Check with `php -v`.

### Session not starting
Ensure `config.ini` exists in `_protected/app/configs/`. Created by installer or copied from `_tests/Unit/fixtures/config.ini`.

## Adding New Features (Full Checklist)

### New API Endpoint
1. Controller: `_protected/app/system/modules/oauth2/controllers/{Name}Controller.php` — add public method
2. Route: `_protected/app/configs/routes/en.xml` — add `<route>` element
3. Model: `_protected/app/system/modules/oauth2/models/` — add data access if needed
4. Frontend: `_frontend/src/pages/{page}.astro` — add `apiGet/apiPost` call in `<script>`
5. Test: `curl` the endpoint, then test from browser

### New Frontend Page
1. Create: `_frontend/src/pages/{name}.astro`
2. Router: add to `router.php` `$staticRoutes` array
3. Build: `npm run build` → `_static/{name}.html`
4. Test: open `http://localhost:4321/{name}`

### Modify Existing Page
1. Edit: `_frontend/src/pages/{name}.astro`
2. Build: `npm run build`
3. Test: refresh browser

### Modify Existing API
1. Edit controller: `_protected/app/system/modules/oauth2/controllers/{Name}Controller.php`
2. No rebuild needed — PHP is interpreted
3. Test: `curl` or browser
