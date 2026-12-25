<?php
// Test-only TLS simulation on a loopback PHP server. Never deploy this file.
if ( PHP_SAPI !== 'cli-server' || ! getenv( 'MGD_TEST_WP' ) ) { exit( 1 ); }
$_SERVER['HTTPS'] = 'on';
require rtrim( getenv( 'MGD_TEST_WP' ), '/' ) . '/index.php';
