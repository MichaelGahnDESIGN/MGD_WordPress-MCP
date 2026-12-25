<?php
// Test-only TLS simulation on a loopback PHP server. Never deploy this file.
if ( PHP_SAPI !== 'cli-server' || ! getenv( 'MGD_TEST_WP' ) ) { exit( 1 ); }
$_SERVER['HTTPS'] = 'on';
$root = realpath( getenv( 'MGD_TEST_WP' ) );
$path = parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
$target = realpath( $root . $path );
if ( $target && str_starts_with( $target, $root . DIRECTORY_SEPARATOR ) ) {
    if ( is_dir( $target ) ) { $target .= '/index.php'; }
    if ( is_file( $target ) && str_ends_with( $target, '.php' ) ) {
        $_SERVER['SCRIPT_FILENAME'] = $target;
        $_SERVER['SCRIPT_NAME'] = substr( $target, strlen( $root ) );
        chdir( dirname( $target ) );
        require $target;
        return;
    }
    if ( is_file( $target ) ) { return false; }
}
require $root . '/index.php';
