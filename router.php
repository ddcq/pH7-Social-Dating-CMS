<?php
/**
 * PHP built-in server router for pH7CMS dev.
 * Usage: php -S 127.0.0.1:8080 router.php
 *
 * Replaces nginx by routing requests to either:
 *   - Static Astro HTML pages in _static/
 *   - pH7CMS index.php (with mod_rewrite simulation)
 */

$root = __DIR__;
$uri  = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// ── Simulate Apache mod_rewrite env ──────────────────────────
$_SERVER['HTTP_MOD_REWRITE'] = 'On';

// ── Block sensitive files ────────────────────────────────────
if (preg_match('#(/\.(?!well-known/))|(\.(ini|log|sql|bak|tmp|cache|lock|md)$)#i', $uri)
    && basename($uri) !== '.htaccess'
) {
    http_response_code(403);
    echo '403 Forbidden';
    return false;
}

// ── Block protected directory ────────────────────────────────
if (strpos($uri, '/_protected') === 0) {
    http_response_code(403);
    echo '403 Forbidden';
    return false;
}

// ── Static Astro page routes ─────────────────────────────────
$staticRoutes = [
    '/'             => 'index.html',
    '/login'        => 'login.html',
    '/signup'       => 'signup.html',
    '/browse'       => 'browse.html',
    '/profile'      => 'profile.html',
    '/mail'         => 'mail.html',
    '/hot-or-not'   => 'hot-or-not.html',
    '/photo-gallery' => 'photo-gallery.html',
    '/add-album'    => 'add-album.html',
    '/forgot-password' => 'forgot-password.html',
];

if (isset($staticRoutes[$uri])) {
    $file = $root . '/_static/' . $staticRoutes[$uri];
    if (file_exists($file)) {
        header('Content-Type: text/html; charset=utf-8');
        readfile($file);
        return true;
    }
}

// /profile-view/* → profile-view.html
if (preg_match('#^/new-profile/#', $uri)) {
    $file = $root . '/_static/profile-view.html';
    if (file_exists($file)) {
        header('Content-Type: text/html; charset=utf-8');
        readfile($file);
        return true;
    }
}

// ── Avatar images ────────────────────────────────────────────
if (preg_match('#^/(?:_protected/)?data/system/modules/user/avatar/#', $uri)) {
    $sAvatarFile = $root . '/_protected' . $uri;
    if (file_exists($sAvatarFile)) {
        header('Content-Type: image/jpeg');
        header('Cache-Control: public, max-age=2592000');
        readfile($sAvatarFile);
        return true;
    }
    http_response_code(404);
    return false;
}

// ── Serve existing static files (_static/*, _frontend/public/*) ─
$file = $root . $uri;
if ($uri !== '/' && file_exists($file) && is_file($file)) {
    return false; // let PHP built-in server handle it
}

// ── mod_rewrite test endpoint ────────────────────────────────
if ($uri === '/test_mod_rewrite') {
    header('Content-Type: text/plain');
    echo 'mod_rewrite Works!';
    return true;
}

// ── Default: route everything else to pH7CMS index.php ───────
// Strip query string from REQUEST_URI so the framework's URI parser
// gets clean path segments (query params are still in $_GET/$_SERVER['QUERY_STRING']).
$_SERVER['REQUEST_URI'] = $uri;
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

require $root . '/index.php';
