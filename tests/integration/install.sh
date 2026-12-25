#!/usr/bin/env bash
# Install a disposable, isolated WordPress 7.1 with the official adapter and SQLite integration.
set -euo pipefail
: "${MGD_TEST_WP:?Set MGD_TEST_WP to a disposable empty directory}"
ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
PHP="${MGD_TEST_PHP:-php}"
mkdir -p "$MGD_TEST_WP"
test ! -e "$MGD_TEST_WP/wp-config.php"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
curl -fsSL https://wordpress.org/wordpress-7.1.zip -o "$TMP/wp.zip"
unzip -q "$TMP/wp.zip" -d "$TMP"
cp -a "$TMP/wordpress/." "$MGD_TEST_WP/"
curl -fsSL https://github.com/WordPress/mcp-adapter/releases/download/v0.7.4/mcp-adapter.zip -o "$TMP/adapter.zip"
curl -fsSL https://downloads.wordpress.org/plugin/sqlite-database-integration.3.2.1.zip -o "$TMP/sqlite.zip"
unzip -q "$TMP/adapter.zip" -d "$MGD_TEST_WP/wp-content/plugins/"
unzip -q "$TMP/sqlite.zip" -d "$MGD_TEST_WP/wp-content/plugins/"
if [[ "${MGD_TEST_WOO:-0}" == 1 ]]; then
    curl -fsSL https://downloads.wordpress.org/plugin/woocommerce.11.2.2.zip -o "$TMP/woo.zip"
    unzip -q "$TMP/woo.zip" -d "$MGD_TEST_WP/wp-content/plugins/"
fi
cp "$MGD_TEST_WP/wp-content/plugins/sqlite-database-integration/db.copy" "$MGD_TEST_WP/wp-content/db.php"
cp -a "$ROOT/mgd-wordpress-mcp" "$MGD_TEST_WP/wp-content/plugins/"
cat > "$MGD_TEST_WP/wp-config.php" <<'PHP'
<?php
define('DB_NAME','mgd_test');
define('DB_USER','mgd_test');
define('DB_PASSWORD','');
define('DB_HOST','localhost');
define('DB_CHARSET','utf8mb4');
define('DB_COLLATE','');
define('WP_HOME','https://127.0.0.1:8765');
define('WP_SITEURL',WP_HOME);
define('WP_HTTP_BLOCK_EXTERNAL',true);
define('DISABLE_WP_CRON',true);
define('WP_DEBUG',true);
define('WP_DEBUG_DISPLAY',false);
$table_prefix='wp_';
if(!defined('ABSPATH'))define('ABSPATH',__DIR__.'/');
require_once ABSPATH.'wp-settings.php';
PHP
"$PHP" "$ROOT/tests/integration/fixture.php" install
