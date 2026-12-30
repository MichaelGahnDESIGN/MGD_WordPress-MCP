<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Platform\WordPress;

use Mgd\WordPressMcp\Kit\Support\Text;

// Knopf "Auf Originalzustand zurücksetzen" in MGD Tools (Kit 1.33), nur WordPress/WooCommerce-Plugins
// Nur Administratoren, Nonce je Plugin, erst Bestätigungsseite mit Warnung, dann Sicherung + Original über den Dienst (Konto/Domain), Plugin-Ordner + mitgeliefertes Theme (Kit 1.35)
final class OriginalReset
{
    public const ACTION = 'mgd_tools_reset';
    public const QUERY = 'mgd_reset';
    public const WARN = 'Achtung: Eigene Änderungen an den Dateien dieses Plugins und seines mitgelieferten Themes gehen dabei verloren. Deine Einstellungen, Inhalte, Uploads, ein Child-Theme und eigene custom.css- und custom.js-Dateien im Theme bleiben unverändert. Vorher wird eine Sicherung der alten Dateien angelegt, mit der du alles wieder zurückholen kannst.';
    public const LINK = 'Auf Originalzustand zurücksetzen';
    public const CONFIRM_BOX = 'Ich habe verstanden, dass eigene Änderungen an den Programmdateien verloren gehen.';
    public const GO = 'Jetzt zurücksetzen';
    public const RESTORE = 'Sicherung zurückspielen';
    public const CANCEL = 'Abbrechen';

    public static function nonceAction(string $file): string
    {
        return self::ACTION . '_' . $file;
    }

    public static function url(string $file, \Closure $nonce): string
    {
        return 'admin-post.php?' . http_build_query(['action' => self::ACTION, 'plugin' => $file, '_wpnonce' => (string) $nonce(self::nonceAction($file))]);
    }

    /** Meldung nach dem Zurückleiten (nur kurze, feste Codes in der Adresse, Text kommt aus dem Transient) */
    public static function message(array $get): string
    {
        if (!isset($get[self::QUERY]) || !is_string($get[self::QUERY]) || preg_match('/^[a-f0-9]{16}$/D', $get[self::QUERY]) !== 1) {
            return '';
        }
        $m = \get_transient('mgd_kit_reset_' . $get[self::QUERY]);

        return is_string($m) ? $m : '';
    }

    public static function handle(string $owner): void
    {
        $file = is_string($_REQUEST['plugin'] ?? null) ? (string) $_REQUEST['plugin'] : '';
        $back = \admin_url('admin.php?page=' . Tools::PARENT);
        try {
            $entry = self::entry($file);
            $ok = $entry !== null && \current_user_can('manage_options') && \current_user_can('update_plugins')
                && \wp_verify_nonce((string) ($_REQUEST['_wpnonce'] ?? ''), self::nonceAction($file)) !== false
                && PluginToggle::allowed($file, PluginToggle::known($owner), CatalogState::wpPlugins());
            if (!$ok) {
                \wp_safe_redirect($back);
                exit;
            }
            $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
            if ($method !== 'POST') {
                self::confirmPage($entry, $file);
            }
            $do = (string) ($_POST['mgd_reset_do'] ?? '');
            if ($do === 'restore' && $entry['restore'] instanceof \Closure) {
                $r = (array) ($entry['restore'])();
            } elseif ($do === 'reset' && ($_POST['mgd_reset_confirm'] ?? '') === '1' && $entry['reset'] instanceof \Closure) {
                $r = (array) ($entry['reset'])();
            } else {
                \wp_safe_redirect($back);
                exit;
            }
            $id = bin2hex(random_bytes(8));
            \set_transient('mgd_kit_reset_' . $id, (is_string($r['msg'] ?? null) ? $r['msg'] : 'Das hat nicht geklappt.'), 300);
            \wp_safe_redirect(\add_query_arg(self::QUERY, $id, $back));
            exit;
        } catch (\Throwable) {
            \wp_safe_redirect($back);
            exit;
        }
    }

    /** @return array<string,mixed>|null */
    private static function entry(string $file): ?array
    {
        foreach (Tools::entries() as $e) {
            if ((string) $e['basename'] === $file && ($e['reset'] ?? null) instanceof \Closure) {
                return $e;
            }
        }

        return null;
    }

    private static function customWarn(string $file): string
    {
        return defined('WP_PLUGIN_DIR') ? \Mgd\WordPressMcp\Kit\License\CustomPackage::resetWarn(constant('WP_PLUGIN_DIR') . '/' . \dirname($file)) : '';
    }

    /** @param array<string,mixed> $e */
    private static function confirmPage(array $e, string $file): never
    {
        $post = \admin_url('admin-post.php');
        $hidden = '<input type="hidden" name="action" value="' . Text::e(self::ACTION) . '"><input type="hidden" name="plugin" value="' . Text::e($file) . '">'
            . (string) \wp_nonce_field(self::nonceAction($file), '_wpnonce', true, false);
        $html = '<h1>' . Text::e(self::LINK) . ': ' . Text::e((string) $e['name']) . '</h1><p>' . Text::e(trim(self::WARN . ' ' . self::customWarn($file))) . '</p>'
            . '<form method="post" action="' . Text::e($post) . '">' . $hidden . '<input type="hidden" name="mgd_reset_do" value="reset">'
            . '<p><label><input type="checkbox" name="mgd_reset_confirm" value="1" required> ' . Text::e(self::CONFIRM_BOX) . '</label></p>'
            . '<p><button type="submit" class="button button-primary">' . Text::e(self::GO) . '</button> '
            . '<a class="button" href="' . Text::e(\admin_url('admin.php?page=' . Tools::PARENT)) . '">' . Text::e(self::CANCEL) . '</a></p></form>';
        $time = ($e['backup'] ?? null) instanceof \Closure ? ($e['backup'])() : null;
        if (is_int($time) && ($e['restore'] ?? null) instanceof \Closure) {
            $html .= '<hr><form method="post" action="' . Text::e($post) . '">' . $hidden . '<input type="hidden" name="mgd_reset_do" value="restore">'
                . '<p>' . Text::e(sprintf('Es gibt eine Sicherung vom %s.', (string) \wp_date('d.m.Y H:i', $time))) . '</p>'
                . '<p><button type="submit" class="button">' . Text::e(self::RESTORE) . '</button></p></form>';
        }
        \wp_die($html, Text::e(self::LINK), ['response' => 200, 'back_link' => false]);
    }
}
