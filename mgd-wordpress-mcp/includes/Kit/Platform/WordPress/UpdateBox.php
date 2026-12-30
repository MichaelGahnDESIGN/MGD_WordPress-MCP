<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Platform\WordPress;

use Mgd\WordPressMcp\Kit\Support\Text;

// Kasten "MGD Tools" unter Dashboard > Aktualisierungen (Kit 1.23): Nach Updates suchen + Seite im Lizenzsystem eintragen
// Kommt nur EINMAL (Kit-Kopie mit dem Menü, siehe Tools::owner), nur mit mindestens einem aktiven MGD-Plugin/Theme.
// Nie Token oder Schlüssel in der Anzeige, nur Ja/Nein, Lizenzart und Namen
final class UpdateBox
{
    public const ACTION = 'mgd_tools_search';
    public const NONCE = '_mgd_tools_search_nonce';
    public const DETAILS = 'mgd_kit_acc_details';
    public const DETAILS_TTL = 300;
    // Rückgabe im Link nach dem Suchen (Anzahl gefundener Updates)
    public const FOUND_ARG = 'mgd_upd';
    public const MANUAL_ARG = 'mgd_upd_man';

    /** Domain-Status für den Kasten: kurz zwischenspeichern, Fehler = null (nicht erreichbar) @return array{verified:bool,license:string,private:list<array{name:string,access:bool}>}|null */
    public static function details(bool $fresh = false): ?array
    {
        if (!$fresh) {
            $c = \get_transient(self::DETAILS);
            if (is_array($c) && isset($c['verified'])) {
                return $c;
            }
        }
        if (!AccountLink::core()->hasCredentials()) {
            return null;
        }
        [$code, $j] = AccountLink::core()->call('status');
        if ($code !== 200) {
            return null;
        }
        $priv = [];
        foreach (is_array($j['private'] ?? null) ? $j['private'] : [] as $p) {
            if (is_array($p) && is_string($p['name'] ?? null) && count($priv) < 30) {
                $priv[] = ['name' => mb_substr($p['name'], 0, 80), 'access' => ($p['access'] ?? false) === true];
            }
        }
        $d = ['verified' => ($j['domain_verified'] ?? false) === true, 'license' => in_array($j['license'] ?? '', ['free', 'paid'], true) ? (string) $j['license'] : '', 'private' => $priv];
        \set_transient(self::DETAILS, $d, self::DETAILS_TTL);

        return $d;
    }

    /**
     * Suchen: Kit-Zwischenspeicher + WP-Angebote verwerfen, neu fragen (Plugins UND Themes)
     * @return int Anzahl MGD-Produkte mit neuer Version
     */
    public static function search(): int
    {
        global $wpdb;
        if (isset($wpdb) && is_object($wpdb)) {
            foreach ((array) $wpdb->get_col("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE '\\_site\\_transient\\_mgd\\_kit\\_upd\\_%'") as $o) {
                \delete_site_transient(substr((string) $o, strlen('_site_transient_')));
            }
        }
        foreach (Tools::entries() as $e) {
            \delete_site_transient('mgd_kit_upd_' . str_replace('-', '_', (string) $e['product']));
        }
        \delete_site_transient('update_plugins');
        \delete_site_transient('update_themes');
        \delete_transient(self::DETAILS);
        if (function_exists('wp_update_plugins')) {
            \wp_update_plugins();
        }
        if (function_exists('wp_update_themes')) {
            \wp_update_themes();
        }

        return self::pending();
    }

    /** neue Versionen bei Plugins ohne automatische Updates, einmal nachsehen (nur auf Klick) */
    public static function manualCount(): int
    {
        $n = 0;
        foreach (Tools::entries() as $e) {
            try {
                if ($e['status'] instanceof \Closure && (($e['status'])(false)['paused'] ?? '') !== '' && (($e['status'])(true)['newer'] ?? false) === true) {
                    $n++;
                }
            } catch (\Throwable) {
            }
        }

        return $n;
    }

    /** MGD-Produkte, für die WP gerade ein Update kennt */
    public static function pending(): int
    {
        $n = 0;
        $plugins = \get_site_transient('update_plugins');
        $themes = \get_site_transient('update_themes');
        $pr = is_object($plugins) && is_array($plugins->response ?? null) ? $plugins->response : [];
        $tr = is_object($themes) && is_array($themes->response ?? null) ? $themes->response : [];
        foreach (Tools::entries() as $e) {
            $slug = (string) $e['product'];
            if (isset($pr[(string) $e['basename']]) || isset($tr[$slug])) {
                $n++;
            }
        }

        return $n;
    }

    // admin-post: suchen, zurück auf die Aktualisierungen-Seite mit Ergebnis
    public static function handle(): void
    {
        if (!\current_user_can('update_plugins') || \wp_verify_nonce((string) ($_POST[self::NONCE] ?? ''), self::ACTION) === false) {
            \wp_die(\esc_html(UpdateBoxTexts::RETRY), '', ['response' => 403]);
        }
        $n = self::search();
        \wp_safe_redirect(\add_query_arg([self::FOUND_ARG => (string) $n, self::MANUAL_ARG => (string) self::manualCount()], \admin_url('update-core.php')));
        exit;
    }

    // core_upgrade_preamble: nur der Besitzer zeichnet, nur mit Recht
    public static function render(): void
    {
        try {
            if (Tools::owner() === '' || !\current_user_can('update_plugins')) {
                return;
            }
            $manual = isset($_GET[self::MANUAL_ARG]) && is_string($_GET[self::MANUAL_ARG]) && ctype_digit($_GET[self::MANUAL_ARG]) ? (int) $_GET[self::MANUAL_ARG] : 0;
            $found = isset($_GET[self::FOUND_ARG]) && is_string($_GET[self::FOUND_ARG]) && ctype_digit($_GET[self::FOUND_ARG]) ? (int) $_GET[self::FOUND_ARG] : null;
            echo self::html(
                AccountLink::status(),
                self::details(),
                $found,
                (string) \wp_nonce_field(self::ACTION, self::NONCE, true, false),
                (string) \wp_nonce_field(AccountLink::ACTION, AccountLink::NONCE, true, false),
                (string) \admin_url('admin-post.php'),
                \current_user_can('manage_options'),
                $manual
            );
        } catch (\Throwable) {
        }
    }

    /**
     * @param array{state:string,name:?string} $acc
     * @param array{verified:bool,license:string,private:list<array{name:string,access:bool}>}|null $d
     */
    public static function html(array $acc, ?array $d, ?int $found, string $searchNonce, string $accNonce, string $postUrl, bool $canRegister, int $manual = 0): string
    {
        $form = static fn (string $nonce, string $action, string $extra, string $label, bool $primary, bool $newTab = false): string => '<form method="post" action="' . Text::e($postUrl) . '"' . ($newTab ? ' target="_blank" rel="noopener"' : '') . ' style="display:inline-block;margin:0 8px 8px 0">'
            . $nonce . '<input type="hidden" name="action" value="' . Text::e($action) . '">' . $extra
            . '<button type="submit" class="button' . ($primary ? ' button-primary' : '') . '">' . Text::e($label) . '</button></form>';

        $out = '<div class="card" id="mgd-tools-updatebox" style="max-width:none;margin-top:20px"><h2 class="title" style="margin-top:0">' . Text::e(UpdateBoxTexts::TITLE) . '</h2>';
        if ($manual > 0) {
            $out .= '<div class="notice notice-warning inline" role="status"><p>' . Text::e(sprintf(UpdateBoxTexts::FOUND_MANUAL, $manual)) . '</p></div>';
        }
        if ($found !== null && ($found > 0 || $manual === 0)) {
            $out .= '<div class="notice notice-' . ($found > 0 ? 'warning' : 'success') . ' inline" role="status"><p>' . Text::e($found > 0 ? sprintf(UpdateBoxTexts::FOUND, $found) : UpdateBoxTexts::NONE) . '</p></div>';
        }
        $out .= '<p>' . Text::e(UpdateBoxTexts::LEAD) . '</p><p>' . $form($searchNonce, self::ACTION, '', UpdateBoxTexts::SEARCH, true) . '</p>';

        // Status: kurz und klar, ohne Fachwörter
        $rows = [];
        $state = $acc['state'];
        $rows[] = [UpdateBoxTexts::ROW_ACCOUNT, $state === 'connected' ? sprintf(UpdateBoxTexts::CONNECTED, (string) ($acc['name'] ?? '')) : ($state === 'off' ? UpdateBoxTexts::OFFLINE : UpdateBoxTexts::NOT_CONNECTED)];
        if ($d !== null) {
            $rows[] = [UpdateBoxTexts::ROW_DOMAIN, $d['verified'] ? UpdateBoxTexts::DOMAIN_OK : UpdateBoxTexts::DOMAIN_NO];
            $rows[] = [UpdateBoxTexts::ROW_LICENSE, $d['license'] === 'paid' ? UpdateBoxTexts::LICENSE_PAID : ($d['license'] === 'free' ? UpdateBoxTexts::LICENSE_FREE : '–')];
            $blocked = array_values(array_filter($d['private'], static fn (array $p): bool => !$p['access']));
            if ($d['private'] !== []) {
                $rows[] = [UpdateBoxTexts::ROW_PRIVATE, $blocked === [] ? UpdateBoxTexts::PRIVATE_OK : sprintf(UpdateBoxTexts::PRIVATE_NO, implode(', ', array_map(static fn (array $p): string => $p['name'], $blocked)))];
            }
        } elseif ($state !== 'none' && $state !== 'wait') {
            $rows[] = [UpdateBoxTexts::ROW_DOMAIN, UpdateBoxTexts::UNKNOWN];
        }
        $out .= '<table class="widefat striped" style="max-width:640px"><tbody>';
        foreach ($rows as [$k, $v]) {
            $out .= '<tr><th scope="row" style="width:180px">' . Text::e($k) . '</th><td>' . Text::e($v) . '</td></tr>';
        }
        $out .= '</tbody></table>';

        // Eintragen nur, solange nicht verbunden (und mit manage_options)
        if ($state !== 'connected' && $canRegister) {
            if ($state === 'open') {
                $out .= '<p style="margin-top:12px">' . $form($accNonce, AccountLink::ACTION, '<input type="hidden" name="do" value="connect">', UpdateBoxTexts::REGISTER, false, true) . '</p><p class="description">' . Text::e(UpdateBoxTexts::REGISTER_HINT) . '</p>';
            } else {
                $out .= '<p class="description" style="margin-top:12px">' . Text::e($state === 'off' ? UpdateBoxTexts::OFFLINE : UpdateBoxTexts::NEED_REPORT) . '</p>';
            }
        }

        return $out . '</div>';
    }
}
