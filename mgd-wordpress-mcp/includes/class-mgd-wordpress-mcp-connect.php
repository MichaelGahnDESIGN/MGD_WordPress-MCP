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
        if ( 'cancel' === $action ) { delete_option( self::key( 'setup', $id ) ); self::$notice = 'Setup-Schlüssel ungültig gemacht.'; return; }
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
        self::$notice = 'policy' === $action ? 'Freigaben gespeichert.' : ( 'pause' === $action ? 'Verbindung pausiert.' : 'Verbindung fortgesetzt.' );
    }

    public static function tool_names() {
        return array_map( static fn( $name ) => substr( $name, strlen( 'mgd-wordpress-mcp/' ) ),
            array_diff( array_merge( MGD_WordPress_MCP_Abilities::ability_names(), array( 'mgd-wordpress-mcp/environment-status' ) ), array( 'mgd-wordpress-mcp/upload-media-base64' ) ) );
    }

    private static function fields( $id = '' ) {
        wp_nonce_field( 'mgd_connect' );
        echo '<input type="hidden" name="connection_id" value="' . esc_attr( $id ) . '">';
    }

    /** UI-only grouping: actual tool permissions remain server-side. */
    private static function tool_groups() {
        return array(
            'Website & Wissen' => array( 'site-status'=>'Website-Status', 'environment-status'=>'Website-Umgebung', 'integrations'=>'Erkannte Plugins', 'skills-list'=>'Skills auflisten', 'skills-get'=>'Skill lesen' ),
            'Inhalte & Medien' => array( 'list-content'=>'Inhalte auflisten', 'get-content'=>'Inhalt lesen', 'create-content'=>'Inhalt erstellen', 'update-content'=>'Inhalt ändern', 'trash-content'=>'In Papierkorb verschieben', 'list-media'=>'Medien auflisten', 'import-media'=>'Medium importieren', 'set-featured-image'=>'Beitragsbild setzen' ),
            'Design, SEO & Formulare' => array( 'divi-status'=>'Divi-Status', 'divi-get-layout'=>'Divi-Layout lesen', 'divi-save-layout'=>'Divi-Layout speichern', 'divi-replace-text'=>'Divi-Text ersetzen', 'seo-get'=>'SEO-Daten lesen', 'seo-set'=>'SEO-Daten ändern', 'wpforms-run'=>'WPForms-Funktion ausführen' ),
            'Wartung & Sicherheit' => array( 'updraft-backup'=>'Backup starten', 'list-plugins'=>'Plugins auflisten', 'check-updates'=>'Updates prüfen', 'update-plugin'=>'Plugin aktualisieren', 'update-theme'=>'Theme aktualisieren', 'request-approval'=>'Freigabe anfragen', 'audit-log'=>'Audit-Log lesen' ),
        );
    }

    public static function render() {
        $divi = self::native_divi();
        $profiles = array( 'read_only' => 'Nur lesen', 'content_editor' => 'Inhalte bearbeiten', 'admin' => 'Administration', 'full_access' => 'Vollzugriff' );
        $global = MGD_WordPress_MCP_Security::profile();
        $connections = self::records( 'connection' );
        $setups = self::records( 'setup' );
        $pending = self::records( 'pending' );
        $known = self::tool_names();
        $groups = self::tool_groups();
        $grouped = array_merge( ...array_values( $groups ) );
        foreach ( array_diff( $known, array_keys( $grouped ) ) as $slug ) { $groups['Weitere Tools'][$slug] = $slug; }
        ?>
        <div class="mgd-connect">
        <section class="mgd-wpmcp-card mgd-connect-hero">
            <div><h2>Deine Website. Dein KI-Agent.</h2><p>Verbinde einen Agenten in wenigen Minuten. Du entscheidest, was er lesen oder ändern darf.</p></div>
            <span class="mgd-connect-pill"><?php echo self::ready() ? 'Bereit zur Einrichtung' : 'Einrichtung prüfen'; ?></span>
        </section>
        <div class="mgd-connect-summary">
            <a href="#mgd-connections"><strong><?php echo esc_html( count( $connections ) ); ?></strong><span>Verbindungen</span></a>
            <a href="#mgd-approvals"><strong><?php echo esc_html( count( $pending ) ); ?></strong><span>Offene Freigaben</span></a>
            <a href="#mgd-setup-keys"><strong><?php echo esc_html( count( $setups ) ); ?></strong><span>Offene Setup-Schlüssel</span></a>
        </div>
        <?php if ( self::$notice ) : ?><div class="mgd-wpmcp-card mgd-connect-notice" role="status"><?php echo esc_html( self::$notice ); ?></div><?php endif; ?>
        <section class="mgd-wpmcp-card" id="mgd-quick-connect">
            <h2><?php echo self::$prompt ? 'Prompt an deinen Agenten übergeben' : 'Neuen Agenten verbinden'; ?></h2>
            <ol class="mgd-connect-steps"><li>Prompt erstellen</li><li>In deinen Agenten einfügen</li><li>Verbindung prüfen lassen</li></ol>
            <?php if ( self::$prompt ) : ?>
                <p>Der Schlüssel ist einmalig und 30 Minuten gültig. Kopiere den vollständigen Text in deinen MCP-kompatiblen Agenten. Teile ihn nicht öffentlich.</p>
                <label for="mgd-connect-prompt"><strong>Vertraulicher Setup-Prompt</strong></label>
                <textarea id="mgd-connect-prompt" class="large-text code" rows="8" readonly autocomplete="off" spellcheck="false"><?php echo esc_textarea( self::$prompt ); ?></textarea>
                <p class="mgd-connect-actions"><button class="button button-primary" type="button" data-mgd-copy-prompt>Prompt kopieren</button><span data-mgd-copy-status role="status"></span></p>
                <p><a class="button" href="<?php echo esc_url( remove_query_arg( array( '_wpnonce' ) ) . '#mgd-connections' ); ?>">Verbindungen aktualisieren</a></p>
            <?php elseif ( self::ready() ) : ?>
                <form method="post"><?php self::fields(); ?>
                    <label class="mgd-connect-field"><strong>Wie heißt dein Agent?</strong><input name="client_label" type="text" maxlength="100" placeholder="z. B. Codex auf meinem Mac"></label>
                    <details class="mgd-connect-advanced"><summary>Anderes WordPress-Konto verwenden</summary>
                    <label class="mgd-connect-field">WordPress-Benutzername<input name="connect_user" type="text" autocomplete="off" placeholder="Leer = eigenes Konto"></label>
                    <p class="description">Ein separates Konto mit möglichst wenigen Rechten wird empfohlen. Ohne Angabe wird dein aktuelles Konto verwendet.</p></details>
                    <?php if ( $divi['detected'] ) : ?><p><label><input type="checkbox" name="native_divi" value="1"> Nativen Divi MCP zusätzlich verbinden</label><br><span class="description">Divi benötigt seinen eigenen Setup-Prompt und Zugang.</span></p><?php endif; ?>
                    <button class="button button-primary" name="mgd_connect_action" value="generate">Setup-Prompt erstellen</button>
                    <p class="description">Neue Verbindungen beginnen mit Nur lesen. Du kannst später gezielt Rechte vergeben.</p>
                </form>
            <?php else : ?><div class="mgd-connect-notice"><strong>Die Schnelleinrichtung ist noch nicht verfügbar.</strong><p>Benötigt werden HTTPS, der <a href="https://github.com/WordPress/mcp-adapter/releases" target="_blank" rel="noopener noreferrer">offizielle MCP Adapter ab 0.7.4</a> und verfügbare Application Passwords. Multisite wird nicht unterstützt. Die technische Diagnose findest du weiter unten.</p></div><?php endif; ?>
        </section>
        <section class="mgd-wpmcp-card" id="mgd-approvals"><h2>Freigabeanfragen</h2>
            <p>Bestätige nur eine von dir erwartete konkrete Aktion. Die Freigabe ist einmalig und fünf Minuten gültig.</p>
            <?php foreach ( $pending as $id => $row ) : ?><form class="mgd-connect-record" method="post"><?php self::fields( $id ); ?><p><strong><?php echo esc_html( $row['tool'] ); ?></strong> · Konto <?php echo esc_html( $row['user'] ); ?> · ID <?php echo esc_html( $id ); ?></p><pre class="mgd-connect-preview"><?php echo esc_html( $row['preview'] ); ?></pre><p class="mgd-connect-actions"><button class="button button-primary" name="mgd_connect_action" value="approve">Bestätigen</button><button class="button" name="mgd_connect_action" value="reject">Ablehnen</button></p></form><?php endforeach; ?>
            <?php if ( ! $pending ) : ?><p class="mgd-connect-empty">Keine offenen Anfragen. Hier erscheinen Aktionen, die deine Zustimmung brauchen.</p><?php endif; ?>
        </section>
        <section class="mgd-wpmcp-card" id="mgd-connections"><h2>Deine Verbindungen</h2>
            <p>Globales Sicherheitsprofil: <strong><?php echo esc_html( $profiles[$global] ); ?></strong>. Jede Verbindung kann diesen Rahmen nur einschränken.</p>
            <?php foreach ( $connections as $id => $row ) :
                $password_exists = (bool) WP_Application_Passwords::get_user_application_password( $row['user'], $id );
                $active = $password_exists && ! empty( $row['active'] );
                $seen = (bool) get_option( self::key( 'seen', $id ) );
                $profile = $row['profile'] ?? 'read_only';
                $ranks = array_keys( $profiles );
                $effective = $ranks[min( (int) array_search( $global, $ranks, true ), (int) array_search( $profile, $ranks, true ) )];
                ?>
                <details class="mgd-connect-record">
                    <summary><span><strong><?php echo esc_html( $row['label'] ?: 'KI-Agent' ); ?></strong><small><?php echo esc_html( get_userdata( $row['user'] )->user_login ?? 'Konto gelöscht' ); ?> · <?php echo esc_html( $profiles[$effective] ); ?></small></span><span class="mgd-connect-pill <?php echo $active && $seen ? 'is-ready' : ''; ?>"><?php echo esc_html( ! $password_exists ? 'Kennwort widerrufen' : ( ! $active ? 'Pausiert' : ( $seen ? 'Tool-Abruf bestätigt' : 'Wartet auf Tool-Abruf' ) ) ); ?></span></summary>
                    <p class="description">Die Anzeige bestätigt einen früheren Tool-Abruf, keine dauerhafte Live-Verbindung. WordPress-Rechte, globale Schalter und zusätzliche Freigaben gelten weiterhin.</p>
                    <form method="post"><?php self::fields( $id ); ?>
                        <label class="mgd-connect-field"><strong>Maximales Profil dieser Verbindung</strong><select name="connect_profile"><?php foreach ( $profiles as $key => $label ) : ?><option value="<?php echo esc_attr( $key ); ?>" <?php selected( $profile, $key ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label>
                        <details class="mgd-connect-advanced"><summary>Einzelne Tools verwalten (<?php echo esc_html( count( $known ) ); ?>)</summary><p>„Profil übernehmen“ nutzt die bestehenden Rechte. „Sperren“ entzieht Zugriff. „Bestätigen lassen“ verlangt eine Freigabe pro Aktion.</p>
                        <?php foreach ( $groups as $group => $tools ) : ?><fieldset class="mgd-connect-tool-group"><legend><?php echo esc_html( $group ); ?></legend>
                            <?php foreach ( $tools as $slug => $name ) : if ( ! in_array( $slug, $known, true ) ) { continue; } ?><label class="mgd-connect-tool"><span><strong><?php echo esc_html( $name ); ?></strong><small><?php echo esc_html( $slug ); ?></small></span><select name="tools[<?php echo esc_attr( $slug ); ?>]" aria-label="<?php echo esc_attr( 'Zugriff: ' . $name ); ?>"><?php foreach ( array( 'inherit' => 'Profil übernehmen', 'deny' => 'Sperren', 'approve' => 'Bestätigen lassen' ) as $policy => $label ) : ?><option value="<?php echo esc_attr( $policy ); ?>" <?php selected( $row['tools'][$slug] ?? 'inherit', $policy ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label><?php endforeach; ?>
                        </fieldset><?php endforeach; ?></details>
                        <p><button class="button button-primary" name="mgd_connect_action" value="policy">Freigaben speichern</button></p>
                    </form>
                    <form method="post" class="mgd-connect-actions"><?php self::fields( $id ); ?><?php if ( $password_exists ) : ?><button class="button" name="mgd_connect_action" value="<?php echo empty( $row['active'] ) ? 'resume' : 'pause'; ?>"><?php echo empty( $row['active'] ) ? 'Fortsetzen' : 'Pausieren'; ?></button><?php endif; ?><button class="button mgd-connect-danger" name="mgd_connect_action" value="revoke" data-mgd-confirm="Diesen Zugang endgültig widerrufen?">Zugang widerrufen</button></form>
                </details>
            <?php endforeach; ?>
            <?php if ( ! $connections ) : ?><p class="mgd-connect-empty">Noch keine verwalteten Verbindungen. Sobald dein Agent den Setup-Schlüssel einlöst, erscheint er hier.</p><?php endif; ?>
        </section>
        <section class="mgd-wpmcp-card" id="mgd-setup-keys"><h2>Offene Setup-Schlüssel</h2>
            <?php foreach ( $setups as $id => $row ) : ?><form method="post" class="mgd-connect-record mgd-connect-actions"><?php self::fields( $id ); ?><span><?php echo esc_html( $row['label'] . ' · noch ' . max( 0, (int) ceil( ( $row['expires'] - time() ) / 60 ) ) . ' Min.' ); ?></span><button class="button" name="mgd_connect_action" value="cancel">Ungültig machen</button></form><?php endforeach; ?>
            <?php if ( ! $setups ) : ?><p class="mgd-connect-empty">Keine ungenutzten Schlüssel.</p><?php endif; ?>
            <p class="description">Nativer Divi MCP: <?php echo esc_html( $divi['detected'] ? 'Endpunkt erkannt. Authentifizierung separat prüfen.' : 'Nicht erkannt. Du kannst MGD WordPress MCP unabhängig davon verwenden.' ); ?></p>
        </section></div>
        <?php
    }
}
