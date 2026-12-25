<?php
/** Disposable WordPress test site, never use on a production installation. */
if ( PHP_SAPI !== 'cli' || ! getenv( 'MGD_TEST_WP' ) ) { exit( 1 ); }
$root = rtrim( getenv( 'MGD_TEST_WP' ), '/' );
$_SERVER['HTTPS'] = 'on';
$_SERVER['HTTP_HOST'] = '127.0.0.1:8765';
$_SERVER['REQUEST_URI'] = '/';
$command = $argv[1] ?? '';
if ( 'install' === $command ) { define( 'WP_INSTALLING', true ); }
require $root . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
if ( 'install' === $command ) {
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    wp_install( 'MGD integration test', 'mgd_test_admin', 'test@example.invalid', false, '', wp_generate_password( 32 ) );
    wp_set_current_user( 1 );
    foreach ( array( 'mcp-adapter/mcp-adapter.php', 'mgd-wordpress-mcp/mgd-wordpress-mcp.php' ) as $plugin ) {
        $result = activate_plugin( $plugin );
        if ( is_wp_error( $result ) ) { throw new RuntimeException( $result->get_error_message() ); }
    }
    if ( getenv( 'MGD_TEST_WOO' ) === '1' ) {
        $result = activate_plugin( 'woocommerce/woocommerce.php' );
        if ( is_wp_error( $result ) ) { throw new RuntimeException( $result->get_error_message() ); }
    }
    echo "installed\n"; exit;
}
wp_set_current_user( 1 );
if ( 'admin-cookie' === $command ) {
    $expiry = time() + 600;
    $token = WP_Session_Tokens::get_instance( 1 )->create( $expiry );
    echo SECURE_AUTH_COOKIE . '=' . wp_generate_auth_cookie( 1, $expiry, 'secure_auth', $token ) . '; ' . LOGGED_IN_COOKIE . '=' . wp_generate_auth_cookie( 1, $expiry, 'logged_in', $token ); exit;
}
if ( 'woo-product' === $command ) {
    if ( ! class_exists( 'WC_Product_Simple' ) ) { throw new RuntimeException( 'WooCommerce is not active' ); }
    $product = new WC_Product_Simple();
    $product->set_name( 'MGD Testprodukt' );
    $product->set_regular_price( '19.90' );
    $product->set_status( 'publish' );
    $product->save();
    echo $product->get_id(); exit;
}
if ( 'woo-check' === $command ) {
    $product = wc_get_product( (int) $argv[2] );
    if ( ! $product || $product->get_name() !== 'MGD Testprodukt' || (float) $product->get_regular_price() !== 19.9 || $product->get_status() !== 'publish' ) { throw new RuntimeException( 'Product changed' ); }
    echo 'PASS WooCommerce product preserved'; exit;
}
if ( 'updater' === $command ) {
    $product = 'mgd-mcp-wordpress';
    $client = \Mgd\WordPressMcp\Kit\Install\Platform\WordPress::client( $product, 'wordpress', '2.5.8' );
    $updater = new \Mgd\WordPressMcp\Kit\Platform\WordPress\Updater( $client, MGD_WPMCP_BASENAME, '2.5.8' );
    $manifest = array( 'schema' => 1, 'product' => $product, 'version' => MGD_WPMCP_VERSION, 'filename' => 'mgd-wordpress-mcp.zip',
        'size' => 123, 'sha256' => str_repeat( 'a', 64 ), 'root_dir' => 'mgd-wordpress-mcp',
        'download_url' => 'https://github.com/MichaelGahnDESIGN/MGD_WordPress-MCP/releases/download/v' . MGD_WPMCP_VERSION . '/mgd-wordpress-mcp.zip' );
    $cache = 'mgd_kit_upd_mgd_mcp_wordpress';
    set_site_transient( $cache, wp_json_encode( $manifest ), 60 );
    $out = $updater->inject( (object) array( 'response' => array() ) );
    if ( ( $out->response[MGD_WPMCP_BASENAME]->new_version ?? '' ) !== MGD_WPMCP_VERSION ) { throw new RuntimeException( 'No newer version offered' ); }
    $manifest['sha256'] = 'bad';
    set_site_transient( $cache, wp_json_encode( $manifest ), 60 );
    $out = $updater->inject( (object) array( 'response' => array() ) );
    if ( ! empty( $out->response ) ) { throw new RuntimeException( 'Invalid manifest accepted' ); }
    delete_site_transient( $cache );
    echo 'PASS updater manifest and invalid SHA'; exit;
}
if ( 'divi-detection' === $command ) {
    add_action( 'rest_api_init', static function() {
        register_rest_route( 'divi', '/mcp', array( 'methods' => 'POST', 'permission_callback' => '__return_false', 'callback' => '__return_null' ) );
        register_rest_route( 'divi/v1', '/mcp/setup', array( 'methods' => 'POST', 'permission_callback' => '__return_false', 'callback' => '__return_null' ) );
    } );
    $divi = MGD_WordPress_MCP_Connect::native_divi();
    if ( ! $divi['detected'] || ! $divi['setup_available'] ) { throw new RuntimeException( 'Native route detection failed' ); }
    echo 'PASS simulated Divi routes'; exit;
}
if ( 'generate-subscriber' === $command ) {
    $subscriber = get_user_by( 'login', 'mgd_test_subscriber' );
    if ( ! $subscriber ) {
        $uid = wp_insert_user( array( 'user_login' => 'mgd_test_subscriber', 'user_pass' => wp_generate_password( 32 ), 'role' => 'subscriber' ) );
        if ( is_wp_error( $uid ) ) { throw new RuntimeException( 'Cannot create subscriber' ); }
        $subscriber = get_userdata( $uid );
    }
    $id = MGD_WordPress_MCP_Connect::generate( $subscriber->ID, 'Subscriber' );
    if ( is_wp_error( $id ) ) { throw new RuntimeException( $id->get_error_message() ); }
    echo $id; exit;
}
if ( 'generate' === $command ) {
    $id = MGD_WordPress_MCP_Connect::generate( 1, 'Integration' );
    if ( is_wp_error( $id ) ) { throw new RuntimeException( $id->get_error_message() ); }
    echo $id; exit;
}
if ( 'expire' === $command ) {
    $key = MGD_WordPress_MCP_Connect::key( 'setup', hash( 'sha256', $argv[2] ) );
    $row = get_option( $key ); $row['expires'] = time() - 1; update_option( $key, $row, false ); exit;
}
if ( 'approve' === $command ) {
    if ( ! MGD_WordPress_MCP_Approvals::decide( $argv[2], true ) ) { throw new RuntimeException( 'Approval not found' ); } exit;
}
if ( 'global' === $command ) {
    $settings = MGD_WordPress_MCP::get_settings();
    $settings['permission_profile'] = $argv[2];
    foreach ( array( 'writes_enabled', 'maintenance_enabled', 'divi_writes_enabled', 'media_imports_enabled' ) as $toggle ) { $settings[$toggle] = true; }
    update_option( MGD_WordPress_MCP::OPTION_SETTINGS, $settings, false ); exit;
}
$id = $argv[2] ?? '';
$key = MGD_WordPress_MCP_Connect::key( 'connection', $id );
$row = get_option( $key );
if ( ! is_array( $row ) ) { throw new RuntimeException( 'Connection missing' ); }
switch ( $command ) {
    case 'policy': $row['profile'] = $argv[3]; $row['tools'] = json_decode( $argv[4], true ); update_option( $key, $row, false ); break;
    case 'pause': case 'resume': $row['active'] = 'resume' === $command; update_option( $key, $row, false ); break;
    case 'revoke': if ( ! MGD_WordPress_MCP_Connect::revoke( $id, $row ) ) { throw new RuntimeException( 'Revoke failed' ); } break;
    case 'seen': echo (int) get_option( MGD_WordPress_MCP_Connect::key( 'seen', $id ) ); break;
    default: throw new RuntimeException( 'Unknown command' );
}
