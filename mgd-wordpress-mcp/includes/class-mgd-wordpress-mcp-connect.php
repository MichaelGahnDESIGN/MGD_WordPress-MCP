<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Remote access is limited to this plugin; the native WP password is never persisted here. */
final class MGD_WordPress_MCP_Connect {
    const APP_ID = 'ee5483b2-c909-45c1-8c7c-99a9274bbdcc';
    const PREFIX = 'mgd_wpmcp_connect_';
    const TTL = 1800;
    private static $credential = '';
    private static $managed = false;
    private static $notice = null;
    private static $prompt = '';

    public static function init() {
        add_action( 'rest_api_init', array( self::class, 'routes' ) );
        add_action( 'wp_authenticate_application_password_errors', array( self::class, 'auth_errors' ), 10, 3 );
        add_action( 'application_password_did_authenticate', array( self::class, 'authenticated' ), 10, 2 );
        add_filter( 'rest_pre_dispatch', array( self::class, 'scope' ), 1, 3 );
        add_filter( 'rest_request_after_callbacks', array( self::class, 'observe' ), 20, 3 );
        add_action( 'admin_init', array( self::class, 'admin_action' ) );
        add_action( 'mgd_wpmcp_connect_cleanup', array( self::class, 'cleanup' ) );
        if ( ! wp_next_scheduled( 'mgd_wpmcp_connect_cleanup' ) ) { wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', 'mgd_wpmcp_connect_cleanup' ); }
    }

    public static function key( $kind, $id ) { return self::PREFIX . $kind . '_' . $id; }
    public static function records( $kind ) {
        global $wpdb;
        $prefix = self::key( $kind, '' );
        $keys = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( $prefix ) . '%' ) );
        $rows = array();
        foreach ( $keys as $key ) {
            $row = get_option( $key );
            if ( ! is_array( $row ) ) { continue; }
            if ( isset( $row['expires'] ) && $row['expires'] <= time() ) {
                delete_option( $key );
                continue;
            }
            $rows[ substr( $key, strlen( $prefix ) ) ] = $row;
        }
        return $rows;
    }

    public static function ready() {
        return ! is_multisite() && is_ssl() && 'https' === wp_parse_url( rest_url(), PHP_URL_SCHEME )
            && class_exists( '\\WP\\MCP\\Core\\McpAdapter' ) && function_exists( 'wp_register_ability' )
            && defined( 'WP_MCP_VERSION' ) && version_compare( WP_MCP_VERSION, '0.7.4', '>=' )
            && wp_is_application_passwords_available();
    }

    public static function generate( $user_id, $label ) {
        if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_user', $user_id ) || ! self::ready() ) {
            return self::error( 'setup_unavailable', 'Einrichtung benötigt HTTPS, den MCP Adapter, Application Passwords und Administratorrechte.', 403 );
        }
        $user = get_userdata( $user_id );
        if ( ! $user || ! user_can( $user, 'read' ) || ! wp_is_application_passwords_available_for_user( $user ) ) {
            return self::error( 'setup_user', 'Das gewählte Konto ist nicht verfügbar.', 400 );
        }
        if ( count( self::records( 'setup' ) ) >= 20 || count( self::records( 'connection' ) ) >= 50 ) {
            return self::error( 'setup_limit', 'Zu viele offene Schlüssel oder Verbindungen. Bitte nicht benötigte Zugänge entfernen.', 429 );
        }
        $token = bin2hex( random_bytes( 32 ) );
        $hash = hash( 'sha256', $token );
        $row = array( 'user' => $user_id, 'label' => substr( sanitize_text_field( $label ), 0, 100 ), 'expires' => time() + self::TTL );
        if ( ! add_option( self::key( 'setup', $hash ), $row, '', false ) ) {
            return self::error( 'setup_store', 'Schlüssel konnte nicht gespeichert werden.', 500 );
        }
        return $token;
    }

    public static function routes() {
        register_rest_route( 'mgd-wordpress-mcp/v1', '/setup', array(
            'methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => array( self::class, 'redeem' ),
        ) );
    }

    public static function error( $code, $message, $status = 403 ) {
        return new WP_Error( 'mgd_mcp_' . $code, $message, array( 'status' => $status ) );
    }

    public static function redeem( WP_REST_Request $request ) {
        nocache_headers();
        if ( ! self::ready() ) { return self::error( 'setup_unavailable', 'Einrichtung ist nicht verfügbar.', 503 ); }
        $content_type = strtolower( trim( explode( ';', $request->get_header( 'content-type' ) )[0] ) );
        $token = $request->get_body();
        if ( 'text/plain' !== $content_type || ! preg_match( '/\A[a-f0-9]{64}\z/D', $token ) ) {
            return self::error( 'setup_format', 'Erwartet wird ein einmaliger 64-stelliger Schlüssel als text/plain.', 400 );
        }
        $key = self::key( 'setup', hash( 'sha256', $token ) );
        $row = get_option( $key );
        // delete_option succeeds for exactly one claimant, even when requests race.
        if ( ! is_array( $row ) || $row['expires'] <= time() || ! delete_option( $key ) ) {
            return self::error( 'setup_invalid', 'Schlüssel ungültig, abgelaufen oder bereits verwendet. Erstelle einen neuen.', 410 );
        }
        $user = get_userdata( $row['user'] );
        if ( ! $user || ! user_can( $user, 'read' ) || ! wp_is_application_passwords_available_for_user( $user ) ) {
            return self::error( 'setup_user', 'Konto nicht verfügbar.', 403 );
        }
        $generated = WP_Application_Passwords::create_new_application_password( $user->ID, array(
            'name' => 'MGD MCP ' . wp_generate_uuid4(), 'app_id' => self::APP_ID,
        ) );
        if ( is_wp_error( $generated ) ) { return self::error( 'setup_password', 'Application Password konnte nicht erstellt werden.', 500 ); }
        list( $password, $item ) = $generated;
        $uuid = $item['uuid'];
        $record = array( 'user' => $user->ID, 'label' => $row['label'], 'profile' => 'read_only',
            'active' => true, 'tools' => array(), 'created' => time(), 'verified' => 0 );
        if ( ! add_option( self::key( 'connection', $uuid ), $record, '', false ) ) {
            WP_Application_Passwords::delete_application_password( $user->ID, $uuid );
            return self::error( 'setup_store', 'Verbindung konnte nicht gespeichert werden.', 500 );
        }
        $response = new WP_REST_Response( array(
            'authorization' => 'Basic ' . base64_encode( $user->user_login . ':' . $password ),
            'endpoint' => MGD_WordPress_MCP::adapter_endpoint_url(), 'connection_id' => $uuid,
            'profile' => 'read_only',
        ), 201 );
        $response->header( 'Cache-Control', 'no-store, private, max-age=0' );
        $response->header( 'Pragma', 'no-cache' );
        return $response;
    }

    public static function auth_errors( $errors, $user, $item ) {
        if ( ( $item['app_id'] ?? '' ) !== self::APP_ID ) { return; }
        $row = get_option( self::key( 'connection', $item['uuid'] ) );
        $route = $GLOBALS['wp']->query_vars['rest_route'] ?? '';
        if ( ! is_string( $route ) || '/' . MGD_WPMCP_MCP_ENDPOINT !== untrailingslashit( $route ) || ! defined( 'REST_REQUEST' ) || ! REST_REQUEST || ! is_ssl() || is_multisite() ||
            ! is_array( $row ) || empty( $row['active'] ) || (int) $row['user'] !== (int) $user->ID ) {
            $errors->add( 'mgd_mcp_connection_blocked', 'MGD-Verbindung ist nicht aktiv oder außerhalb ihres Geltungsbereichs.' );
        }
    }

    public static function authenticated( $user, $item ) {
        self::$credential = $item['uuid'];
        self::$managed = ( $item['app_id'] ?? '' ) === self::APP_ID;
    }

    public static function principal() {
        return self::$credential ? 'app:' . self::$credential : 'session:' . hash( 'sha256', (string) wp_get_session_token() );
    }

    public static function connection() {
        if ( ! self::$managed ) { return null; }
        $row = get_option( self::key( 'connection', self::$credential ) );
        return is_array( $row ) && ! empty( $row['active'] ) && (int) $row['user'] === get_current_user_id() ? $row : false;
    }

    public static function scope( $result, $server, $request ) {
        wp_get_current_user(); // Resolve application-password authentication before dispatch.
        if ( self::$managed && ( ! self::connection() || '/' . MGD_WPMCP_MCP_ENDPOINT !== untrailingslashit( $request->get_route() ) ) ) {
            return self::error( 'connection_scope', 'Dieses Application Password gilt nur für den MGD MCP-Endpunkt.' );
        }
        return $result;
    }

    public static function observe( $response, $handler, $request ) {
        if ( ! self::$managed || '/' . MGD_WPMCP_MCP_ENDPOINT !== untrailingslashit( $request->get_route() ) || is_wp_error( $response ) ) {
            return $response;
        }
        $body = $request->get_json_params();
        $rest = rest_ensure_response( $response );
        $data = json_decode( wp_json_encode( $rest->get_data() ), true );
        // Only record actual successful discovery, not a ping or attempted handshaking.
        if ( ( $body['method'] ?? '' ) === 'tools/list' && $rest->get_status() < 300 && is_array( $data ) && isset( $data['result']['tools'] ) && ! isset( $data['error'] ) && self::connection() ) {
            // Separate option avoids rewriting policy while an administrator is editing it.
            update_option( self::key( 'seen', self::$credential ), time(), false );
        }
        return $response;
    }

    public static function native_divi() {
        $routes = rest_get_server()->get_routes();
        $mcp = isset( $routes['/divi/mcp'] ) || isset( $routes['/divi/mcp/'] );
        $setup = isset( $routes['/divi/v1/mcp/setup'] );
        return array( 'detected' => $mcp, 'setup_available' => $setup, 'endpoint' => $mcp ? rest_url( 'divi/mcp/' ) : null );
    }

    public static function prompt( $token, $divi = false ) {
        $endpoint = MGD_WordPress_MCP::adapter_endpoint_url();
        $suffix = substr( hash( 'sha256', $endpoint ), 0, 10 );
        $name = 'mgd-wordpress-' . $suffix;
        $env = 'MGD_WPMCP_AUTH_' . strtoupper( $suffix );
        $setup = rest_url( 'mgd-wordpress-mcp/v1/setup' ) . '#' . $token;
        return "Verbinde diesen MCP-Client mit meiner WordPress-Website.\n"
            . "Einmaliger Setup-Link (30 Minuten gültig, vertraulich): " . $setup . "\n"
            . "MCP-Endpunkt: " . $endpoint . "\n"
            . "1. Verwende ausschließlich HTTPS ohne Redirects. POSTe die 64 Zeichen nach # genau einmal als rohen text/plain-Body an die Setup-URL ohne Fragment; Query unverändert lassen. Bei Fehler nicht erneut einlösen, sondern neuen Schlüssel erfragen. Keine Secrets ausgeben oder loggen.\n"
            . "2. Prüfe, dass endpoint in der JSON-Antwort exakt dem obigen Endpunkt entspricht. Verwende authorization vollständig (inklusive Basic) nur für diesen Endpunkt.\n"
            . "3. Sende JSON-RPC initialize mit protocolVersion 2025-11-25, capabilities {}, clientInfo (name/version). Akzeptiere application/json und text/event-stream. Sende danach notifications/initialized und tools/list; verwende die tatsächlich ausgehandelte MCP-Protocol-Version und ggf. Mcp-Session-Id in beiden Requests. Prüfe JSON-RPC-Fehler, nicht nur HTTP-Status.\n"
            . "4. Speichere erst nach erfolgreichem tools/list den Server unter " . $name . " (vorhandenen Eintrag derselben URL wiederverwenden; andere Einstellungen erhalten). Codex-TOML (lokale Umgebung mit " . $env . " = vollständiger Authorization-Wert):\n[mcp_servers." . $name . "]\nurl = " . wp_json_encode( $endpoint ) . "\nenv_http_headers = { Authorization = \"" . $env . "\" }\n Andere Clients entsprechend ihrem HTTP-MCP-Format. Keine Secrets in Projektdateien oder Git. Wenn der Client keine sichere Ablage anbietet, frage nach dem lokalen Vorgehen.\n"
            . "5. Melde Toolanzahl, ausgehandelte Version und ggf. erforderlichen Neustart. Bei Fehler Schritt, Status und nächste Handlung (ohne Geheimnisse) nennen. Anfangs ist nur Lesen freigegeben. Lies die entdeckten Tools skills-list und skills-get für Arbeitsregeln.\n"
            . "Projekt: https://github.com/MichaelGahnDESIGN/MGD_WordPress-MCP\n"
            . ( $divi ? "Zusätzlich: Nutze bei Bedarf den nativen Divi MCP als getrennten Server. Frage mich nach dessen eigenem Setup-Prompt aus Divi. Niemals den MGD-Authorization-Header für Divi verwenden.\n" : '' );
    }

    public static function revoke( $uuid, $row ) {
        // Disable first, even if core password deletion fails.
        $row['active'] = false;
        update_option( self::key( 'connection', $uuid ), $row, false );
        $result = WP_Application_Passwords::delete_application_password( $row['user'], $uuid );
        if ( is_wp_error( $result ) && WP_Application_Passwords::get_user_application_password( $row['user'], $uuid ) ) { return false; }
        delete_option( self::key( 'connection', $uuid ) );
        delete_option( self::key( 'seen', $uuid ) );
        return true;
    }

    public static function cleanup() {
        foreach ( array( 'setup', 'pending', 'approved' ) as $kind ) { self::records( $kind ); }
    }

    public static function revoke_all() {
        wp_clear_scheduled_hook( 'mgd_wpmcp_connect_cleanup' );
        foreach ( self::records( 'setup' ) as $id => $row ) { delete_option( self::key( 'setup', $id ) ); }
        foreach ( self::records( 'connection' ) as $id => $row ) { self::revoke( $id, $row ); }
        // Also remove orphaned core credentials (e.g. failure between creation and local save).
        foreach ( get_users( array( 'meta_key' => WP_Application_Passwords::USERMETA_KEY_APPLICATION_PASSWORDS, 'fields' => 'ID' ) ) as $uid ) {
            foreach ( WP_Application_Passwords::get_user_application_passwords( $uid ) as $item ) {
                if ( ( $item['app_id'] ?? '' ) === self::APP_ID ) { WP_Application_Passwords::delete_application_password( $uid, $item['uuid'] ); }
            }
        }
        foreach ( array( 'pending', 'approved' ) as $kind ) {
            foreach ( self::records( $kind ) as $id => $row ) { delete_option( self::key( $kind, $id ) ); }
        }
    }

    public static function admin_action() {
        if ( ! isset( $_POST['mgd_connect_action'] ) ) { return; }
        if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Keine Berechtigung.', '', array( 'response' => 403 ) ); }
        check_admin_referer( 'mgd_connect' );
        if ( ! is_ssl() ) { wp_die( 'HTTPS erforderlich.', '', array( 'response' => 403 ) ); }
        nocache_headers();
        $action = sanitize_key( wp_unslash( $_POST['mgd_connect_action'] ) );
        $id = sanitize_text_field( wp_unslash( $_POST['connection_id'] ?? '' ) );
        if ( 'generate' === $action ) {
            $label = sanitize_text_field( wp_unslash( $_POST['client_label'] ?? 'KI-Agent' ) );
            $username = sanitize_text_field( wp_unslash( $_POST['connect_user'] ?? '' ) );
            $user = $username === '' ? wp_get_current_user() : get_user_by( 'login', $username );
            $token = $user ? self::generate( $user->ID, $label ) : self::error( 'setup_user', 'Benutzername nicht gefunden.', 400 );
            if ( is_wp_error( $token ) ) { self::$notice = $token->get_error_message(); }
            else { self::$prompt = self::prompt( $token, ! empty( $_POST['native_divi'] ) && self::native_divi()['detected'] ); }
            return;
        }
        if ( ! preg_match( '/\A[a-f0-9-]{36,64}\z/D', $id ) ) { return; }
        if ( 'cancel' === $action ) { delete_option( self::key( 'setup', $id ) ); return; }
        if ( in_array( $action, array( 'approve', 'reject' ), true ) ) {
            self::$notice = MGD_WordPress_MCP_Approvals::decide( $id, 'approve' === $action ) ? 'Anfrage bearbeitet.' : 'Anfrage ist nicht mehr verfügbar.';
            return;
        }
        $row = get_option( self::key( 'connection', $id ) );
        if ( ! is_array( $row ) ) { return; }
        if ( 'revoke' === $action ) { self::$notice = self::revoke( $id, $row ) ? 'Zugang widerrufen.' : 'Zugang gesperrt; Kennwort konnte nicht entfernt werden.'; return; }
        if ( 'pause' === $action || 'resume' === $action ) { $row['active'] = 'resume' === $action; }
        elseif ( 'policy' === $action ) {
            $profile = sanitize_key( wp_unslash( $_POST['connect_profile'] ?? '' ) );
            if ( ! in_array( $profile, MGD_WordPress_MCP_Security::profiles(), true ) ) { return; }
            $row['profile'] = $profile;
            $row['tools'] = array();
            $policies = isset( $_POST['tools'] ) && is_array( $_POST['tools'] ) ? wp_unslash( $_POST['tools'] ) : array();
            foreach ( self::tool_names() as $slug ) {
                $policy = $policies[$slug] ?? 'inherit';
                if ( in_array( $policy, array( 'deny', 'approve' ), true ) ) { $row['tools'][$slug] = $policy; }
            }
        } else { return; }
        update_option( self::key( 'connection', $id ), $row, false );
        self::$notice = 'Freigaben gespeichert.';
    }

    public static function tool_names() {
        return array_map( static fn( $name ) => substr( $name, strlen( 'mgd-wordpress-mcp/' ) ),
            array_diff( array_merge( MGD_WordPress_MCP_Abilities::ability_names(), array( 'mgd-wordpress-mcp/environment-status' ) ), array( 'mgd-wordpress-mcp/upload-media-base64' ) ) );
    }

    private static function fields( $id = '' ) {
        wp_nonce_field( 'mgd_connect' );
        echo '<input type="hidden" name="connection_id" value="' . esc_attr( $id ) . '">';
    }

    public static function render() {
        $divi = self::native_divi();
        $profiles = array( 'read_only' => 'Nur lesen', 'content_editor' => 'Inhalte bearbeiten', 'admin' => 'Administration', 'full_access' => 'Vollzugriff' );
        ?>
        <section class="mgd-wpmcp-card">
            <h2>KI-Agent verbinden</h2>
            <p>Erstelle einen einmaligen Schlüssel, kopiere den Prompt in deinen Agenten und lass ihn die Verbindung prüfen. Es wird ein eigener Zugang mit zunächst nur Leserechten eingerichtet.</p>
            <?php if ( self::$notice ) : ?><p role="status"><?php echo esc_html( self::$notice ); ?></p><?php endif; ?>
            <?php if ( self::ready() ) : ?>
                <form method="post"><?php self::fields(); ?>
                    <p><label>Verbindungsname <input name="client_label" type="text" maxlength="100" placeholder="Codex auf meinem Mac"></label></p>
                    <p><label>WordPress-Benutzername <input name="connect_user" type="text" autocomplete="off" placeholder="Leer = eigenes Konto"></label></p>
                    <p class="description">Empfohlen: ein separates Konto mit möglichst wenigen Rechten. Der Einmal-Schlüssel ist 30 Minuten gültig und so vertraulich wie ein Passwort.</p>
                    <?php if ( $divi['detected'] ) : ?><p><label><input type="checkbox" name="native_divi" value="1"> Nativen Divi MCP zusätzlich verbinden (eigener Divi-Zugang erforderlich)</label></p><?php endif; ?>
                    <button class="button button-primary" name="mgd_connect_action" value="generate">Setup-Prompt erstellen</button>
                </form>
            <?php else : ?><p>Für die Schnelleinrichtung sind HTTPS, der offizielle MCP Adapter ab 0.7.4 und verfügbare Application Passwords erforderlich. Multisite wird hierfür noch nicht unterstützt.</p><?php endif; ?>
            <?php if ( self::$prompt ) : ?><label for="mgd-connect-prompt"><strong>Setup-Prompt</strong></label><textarea id="mgd-connect-prompt" class="large-text code" rows="12" readonly autocomplete="off"><?php echo esc_textarea( self::$prompt ); ?></textarea><p><button class="button button-primary" type="button" onclick="const field=document.getElementById('mgd-connect-prompt');navigator.clipboard.writeText(field.value).then(()=>{field.value='';this.disabled=true;this.textContent='Kopiert';})">Prompt kopieren</button></p><?php endif; ?>
            <p>Nativer Divi MCP: <?php echo esc_html( $divi['detected'] ? 'Endpunkt registriert; Authentifizierung separat prüfen.' : 'Nicht erkannt.' ); ?></p>
        </section>
        <section class="mgd-wpmcp-card"><h2>Verbindungen</h2>
        <?php foreach ( self::records( 'connection' ) as $id => $row ) : $password_exists = (bool) WP_Application_Passwords::get_user_application_password( $row['user'], $id ); ?>
            <details><summary><strong><?php echo esc_html( $row['label'] ?: 'KI-Agent' ); ?></strong> · <?php echo esc_html( ! $password_exists ? 'Kennwort in WordPress widerrufen' : ( empty( $row['active'] ) ? 'Pausiert' : 'Aktiv' ) ); ?> · <?php echo esc_html( get_option( self::key( 'seen', $id ) ) ? 'Tool Discovery empfangen' : 'Noch kein bestätigter Tool-Abruf' ); ?></summary>
                <p>Konto: <?php echo esc_html( ( get_userdata( $row['user'] )->user_login ?? 'Gelöscht' ) ); ?> · <?php echo esc_html( $id ); ?></p>
                <form method="post"><?php self::fields( $id ); ?>
                    <p><label>Maximales Profil <select name="connect_profile"><?php foreach ( $profiles as $key => $label ) : ?><option value="<?php echo esc_attr( $key ); ?>" <?php selected( $row['profile'], $key ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label></p>
                    <p>Das globale Profil, WordPress-Rechte und zusätzliche Freigaben bleiben Obergrenzen. „Erben“ kann keine Rechte hinzufügen.</p>
                    <div class="mgd-wpmcp-table-wrap"><table class="widefat striped"><thead><tr><th>Tool</th><th>Zugriff</th></tr></thead><tbody>
                    <?php foreach ( self::tool_names() as $slug ) : ?><tr><td><code><?php echo esc_html( $slug ); ?></code></td><td><select aria-label="<?php echo esc_attr( 'Zugriff ' . $slug ); ?>" name="tools[<?php echo esc_attr( $slug ); ?>]"><?php foreach ( array( 'inherit' => 'Erben', 'deny' => 'Sperren', 'approve' => 'Einzeln bestätigen' ) as $policy => $label ) : ?><option value="<?php echo esc_attr( $policy ); ?>" <?php selected( $row['tools'][$slug] ?? 'inherit', $policy ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></td></tr><?php endforeach; ?>
                    </tbody></table></div><p><button class="button button-primary" name="mgd_connect_action" value="policy">Speichern</button></p>
                </form><form method="post"><?php self::fields( $id ); ?><button class="button" name="mgd_connect_action" value="<?php echo empty( $row['active'] ) ? 'resume' : 'pause'; ?>"><?php echo empty( $row['active'] ) ? 'Fortsetzen' : 'Pausieren'; ?></button> <button class="button" name="mgd_connect_action" value="revoke" onclick="return confirm('Diesen Zugang endgültig widerrufen?')">Widerrufen</button></form>
            </details>
        <?php endforeach; ?>
        <?php if ( ! self::records( 'connection' ) ) : ?><p>Noch keine verwalteten Verbindungen.</p><?php endif; ?>
        <h3>Offene Setup-Schlüssel</h3><?php foreach ( self::records( 'setup' ) as $id => $row ) : ?><form method="post"><?php self::fields( $id ); ?><p><?php echo esc_html( $row['label'] . ' · ' . max( 0, (int) ceil( ( $row['expires'] - time() ) / 60 ) ) . ' Min.' ); ?> <button class="button" name="mgd_connect_action" value="cancel">Ungültig machen</button></p></form><?php endforeach; ?>
        </section>
        <section class="mgd-wpmcp-card"><h2>Freigabeanfragen</h2><p>Bestätige nur eine von dir erwartete konkrete Aktion. Die Freigabe ist einmalig und fünf Minuten gültig.</p>
        <?php foreach ( self::records( 'pending' ) as $id => $row ) : ?><form method="post"><?php self::fields( $id ); ?><p><strong><?php echo esc_html( $row['tool'] ); ?></strong> · Konto <?php echo esc_html( $row['user'] ); ?> · ID <?php echo esc_html( $id ); ?></p><pre style="white-space:pre-wrap;overflow-wrap:anywhere"><?php echo esc_html( $row['preview'] ); ?></pre><p><button class="button button-primary" name="mgd_connect_action" value="approve">Bestätigen</button> <button class="button" name="mgd_connect_action" value="reject">Ablehnen</button></p></form><?php endforeach; ?>
        <?php if ( ! self::records( 'pending' ) ) : ?><p>Keine offenen Anfragen.</p><?php endif; ?>
        </section>
        <?php
    }
}
