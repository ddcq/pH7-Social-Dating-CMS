#!/bin/bash
# pH7CMS Dev Server — starts PHP (with router) and MySQL.
# Usage: bash _tools/dev-server.sh

ROOT="$(cd "$(dirname "$0")/.." && pwd)"

cleanup() {
    echo ""
    echo "Shutting down..."
    [ -n "$PHP_PID" ]   && kill $PHP_PID   2>/dev/null
    [ -n "$MYSQL_PID" ] && kill $MYSQL_PID 2>/dev/null
    wait 2>/dev/null
    echo "All services stopped."
}
trap cleanup INT TERM

echo "=== pH7CMS Dev Server ==="
echo ""

# Kill any leftover processes
echo "[0/2] Cleaning up old processes..."
taskkill //F //IM php.exe 2>/dev/null
taskkill //F //IM mysqld.exe 2>/dev/null
sleep 2
echo "Done."

# MySQL
echo "[1/2] Starting MySQL..."
mysqld --defaults-file="C:/Users/DECLERCQ/scoop/apps/mysql/current/my.ini" &
MYSQL_PID=$!
sleep 2

# PHP with router (handles static pages + pH7CMS routing on :8080)
echo "[2/2] Starting PHP on :8080..."
php -S 127.0.0.1:8080 -t "$ROOT" "$ROOT/router.php" > /dev/null 2>&1 &
PHP_PID=$!
sleep 1

echo ""
echo "  MySQL  : root@127.0.0.1:3306  (no password)"
echo "  PHP    : http://127.0.0.1:8080"
echo ""
echo "  Astro  : npm run dev (in _frontend/) → http://localhost:4321"
echo "  API    : proxied via Astro → :8080"
echo ""
echo "Press Ctrl+C to stop."

wait
