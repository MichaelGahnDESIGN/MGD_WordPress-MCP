<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class MGD_WordPress_MCP_Skills {
    private const SKILLS = array(
        'wordpress' => array( 'title' => 'WordPress sicher bearbeiten', 'version' => '1.0.0', 'applies_to' => 'alle' ),
        'divi' => array( 'title' => 'Divi 5 Workflow', 'version' => '1.0.0', 'applies_to' => 'divi' ),
        'maintenance' => array( 'title' => 'Updates und Backups', 'version' => '1.0.0', 'applies_to' => 'alle' ),
    );
    public static function catalog() {
        $result = array();
        foreach ( self::SKILLS as $id => $entry ) { $result[] = array_merge( array( 'id' => $id ), $entry ); }
        return array( 'skills' => $result, 'catalog_version' => '1.0.0' );
    }
    public static function get( $id ) {
        if ( ! is_string( $id ) || ! isset( self::SKILLS[$id] ) ) { return MGD_WordPress_MCP_Connect::error( 'skill_missing', 'Skill nicht gefunden.', 404 ); }
        $data = file_get_contents( MGD_WPMCP_DIR . 'skills/' . $id . '.md' );
        if ( false === $data ) { return MGD_WordPress_MCP_Connect::error( 'skill_file', 'Skill-Datei fehlt.', 500 ); }
        return array_merge( array( 'id' => $id, 'content' => $data, 'sha256' => hash( 'sha256', $data ) ), self::SKILLS[$id] );
    }
}
