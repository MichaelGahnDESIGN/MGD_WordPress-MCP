<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Human-approved, single-use requests bound to the exact operation and credential. */
final class MGD_WordPress_MCP_Approvals {
    const TTL = 300;

    private static function canonical( $value ) {
        if ( is_array( $value ) ) {
            if ( ! array_is_list( $value ) ) { ksort( $value, SORT_STRING ); }
            foreach ( $value as $key => $item ) { $value[$key] = self::canonical( $item ); }
        }
        return $value;
    }

    public static function authorize( $tool, $input ) {
        $input = is_array( $input ) ? $input : array();
        $token = $input['approval_token'] ?? '';
        unset( $input['approval_token'] );
        $json = wp_json_encode( self::canonical( $input ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION );
        if ( ! is_string( $json ) || strlen( $json ) > 16384 ) {
            return MGD_WordPress_MCP_Connect::error( 'approval_size', 'Freigabeanfrage zu groß. Teile die Aktion in kleinere Schritte.', 400 );
        }
        $principal = MGD_WordPress_MCP_Connect::principal();
        $hash = hash( 'sha256', $json );
        if ( is_string( $token ) && preg_match( '/\A[a-f0-9]{64}\z/D', $token ) ) {
            $key = MGD_WordPress_MCP_Connect::key( 'approved', $token );
            $row = get_option( $key );
            if ( is_array( $row ) && $row['expires'] > time() && $row['principal'] === $principal
                && $row['user'] === get_current_user_id() && $row['tool'] === $tool && hash_equals( $row['hash'], $hash )
                && delete_option( $key ) ) {
                MGD_WordPress_MCP_Audit::log( $tool, 'approval', true, 'Einmalige Freigabe verwendet.' );
                return true;
            }
            return MGD_WordPress_MCP_Connect::error( 'approval_pending', 'Freigabe fehlt, ist abgelaufen oder passt nicht zur Aktion. Prüfe die Freigabeanfrage im WordPress-Backend.' );
        }
        if ( count( MGD_WordPress_MCP_Connect::records( 'pending' ) ) + count( MGD_WordPress_MCP_Connect::records( 'approved' ) ) >= 50 ) {
            return MGD_WordPress_MCP_Connect::error( 'approval_limit', 'Zu viele offene Anfragen.', 429 );
        }
        $id = bin2hex( random_bytes( 32 ) );
        $row = array( 'tool' => $tool, 'hash' => $hash, 'principal' => $principal, 'user' => get_current_user_id(),
            'expires' => time() + self::TTL, 'preview' => wp_json_encode( MGD_WordPress_MCP_Security::redact( $input ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) );
        if ( ! add_option( MGD_WordPress_MCP_Connect::key( 'pending', $id ), $row, '', false ) ) {
            return MGD_WordPress_MCP_Connect::error( 'approval_store', 'Freigabe konnte nicht gespeichert werden.', 500 );
        }
        MGD_WordPress_MCP_Audit::log( $tool, 'approval', false, 'Menschliche Freigabe angefordert.' );
        return MGD_WordPress_MCP_Connect::error( 'approval_required', 'Bitte den Menschen unter MGD Tools > WordPress MCP > Verbindung um Freigabe der Aktion. Wiederhole danach exakt dieselbe Anfrage mit approval_token=' . $id );
    }

    public static function decide( $id, $approve ) {
        if ( ! current_user_can( 'manage_options' ) ) { return false; }
        $key = MGD_WordPress_MCP_Connect::key( 'pending', $id );
        $row = get_option( $key );
        if ( ! is_array( $row ) || $row['expires'] <= time() || ! delete_option( $key ) ) { return false; }
        $result = true;
        if ( $approve ) {
            unset( $row['preview'] );
            $row['expires'] = time() + self::TTL;
            $result = add_option( MGD_WordPress_MCP_Connect::key( 'approved', $id ), $row, '', false );
        }
        MGD_WordPress_MCP_Audit::log( $row['tool'], 'approval', $approve && $result, $approve ? 'Freigabe im Backend bearbeitet.' : 'Freigabe abgelehnt.' );
        return $result;
    }
}
