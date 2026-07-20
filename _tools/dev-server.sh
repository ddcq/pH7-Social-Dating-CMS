#!/bin/bash
# pH7CMS Dev Server — starts PHP, Nginx, and MySQL.
# Usage: bash _tools/dev-server.sh

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
NGINX_HOME="C:/Users/DECLERCQ/scoop/apps/nginx/current"
CONF="$ROOT/_tools/nginx-dev.conf"

cleanup() {
    echo ""
    echo "Shutting down..."
    [ -n "$PHP_PID" ]   && kill $PHP_PID   2>/dev/null
    [ -n "$MYSQL_PID" ] && kill $MYSQL_PID 2>/dev/null
    nginx -p "$NGINX_HOME" -s stop 2>/dev/null
    wait 2>/dev/null
    echo "All services stopped."
}
trap cleanup INT TERM

echo "=== pH7CMS Dev Server ==="
echo ""

# MySQL
echo "[1/3] Starting MySQL..."
mysqld --defaults-file="C:/Users/DECLERCQ/scoop/apps/mysql/current/my.ini" &
MYSQL_PID=$!
sleep 2

# PHP (internal, proxied by Nginx)
echo "[2/3] Starting PHP on :8081..."
php -S 127.0.0.1:8081 -t "$ROOT" > /dev/null 2>&1 &
PHP_PID=$!
sleep 1

# Nginx (public entry point on :8080)
echo "[3/3] Starting Nginx on :8080..."
nginx -p "$NGINX_HOME" -c "$CONF" 2>&1

echo ""
echo "  MySQL  : root@127.0.0.1:3306  (no password)"
echo "  Nginx  : http://127.0.0.1:8080"
echo "  PHP    : http://127.0.0.1:8081 (direct)"
echo ""
echo "Press Ctrl+C to stop."

wait
