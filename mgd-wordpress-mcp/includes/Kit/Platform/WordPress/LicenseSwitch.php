<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Platform\WordPress;

use Mgd\WordPressMcp\Kit\Install\{InstallClient, Settings};
use Mgd\WordPressMcp\Kit\License\{BundledLicense, LicenseChangeTexts, LicenseChangeView};
use Mgd\WordPressMcp\Kit\Support\Text;

// Zustimmung zur neuen Lizenz in MGD Tools (Kit 1.37). Nur der Besitzer (siehe Tools::owner) zeichnet und antwortet
// Ohne Annahme bietet der Updater die neue Version nie an, auch nicht über die automatischen Updates von WordPress
final class LicenseSwitch
{
    public const ACTION = 'mgd_tools_license_change';
    public const NONCE = '_mgd_tools_lic_nonce';
    public const FIELD = 'mgd_kit_licchange';
    public const QUERY = 'mgd_lic';

    /** offene Fragen aller aktiven MGD-Plugins @return list<array{entry:array<string,mixed>,client:InstallClient,license:array<string,mixed>,data:array<string,mixed>}> */
    public static function open(): array
    {
        $root = defined('WP_PLUGIN_DIR') ? (string) constant('WP_PLUGIN_DIR') : '';
        $clients = [];
        foreach (ToolsPages::installClients() as $c) {
            $clients[$c->product()] = $c;
        }
        $out = [];
        foreach (Tools::entries() as $e) {
            $c = $clients[(string) $e['product']] ?? null;
            $dir = dirname((string) $e['basename']);
            if ($c === null || $root === '' || $dir === '.') {
                continue;
            }
            $lic = BundledLicense::read($root . '/' . $dir);
            $d = LicenseChangeView::data($c, $lic);
            if ($d !== null) {
                $out[] = ['entry' => $e, 'client' => $c, 'license' => $lic, 'data' => $d];
            }
        }

        return $out;
    }

    /** Bereich in der Übersicht, '' = nichts zu fragen */
    public static function html(): string
    {
        $out = '';
        foreach (self::open() as $o) {
            $file = (string) $o['entry']['basename'];
            $hidden = '<input type="hidden" name="action" value="' . self::ACTION . '"><input type="hidden" name="plugin" value="' . Text::e($file) . '">'
                . (string) \wp_nonce_field(self::ACTION . '_' . $file, self::NONCE, true, false);
            $out .= LicenseChangeView::html($o['data'], self::FIELD, $hidden, 'button', 'button button-primary', (string) \admin_url('admin-post.php'), (string) $o['entry']['name']);
        }
        // Pro: neue Fassung wird im Konto angenommen, hier nur der Hinweis
        $names = array_column(Tools::entries(), 'name', 'product');
        foreach (ToolsPages::installClients() as $c) {
            $out .= Settings::contractNote($c, (string) ($names[$c->product()] ?? $c->product()));
        }

        return $out;
    }

    public static function message(array $get): string
    {
        return match ($get[self::QUERY] ?? '') {
            'ok' => LicenseChangeTexts::ACCEPTED,
            'hand' => LicenseChangeTexts::ACCEPTED_MANUAL,
            'keep' => LicenseChangeTexts::DECLINED,
            'box' => LicenseChangeTexts::NOT_YET,
            default => '',
        };
    }

    public static function handle(): void
    {
        $to = self::answer($_POST);
        \wp_safe_redirect($to);
        exit;
    }

    /** Zieladresse, testbar ohne exit */
    public static function answer(array $post): string
    {
        $back = Tools::url();
        $file = is_string($post['plugin'] ?? null) ? $post['plugin'] : '';
        try {
            if (!\current_user_can('manage_options') || !\current_user_can('update_plugins')
                || \wp_verify_nonce((string) ($post[self::NONCE] ?? ''), self::ACTION . '_' . $file) === false) {
                return $back;
            }
            foreach (self::open() as $o) {
                if ((string) $o['entry']['basename'] !== $file) {
                    continue;
                }
                $do = $post[self::FIELD] ?? null;
                $r = LicenseChangeView::handle($o['client'], $o['license'], $do, $post[self::FIELD . '_version'] ?? null, ($post[self::FIELD . '_box'] ?? '') === '1');
                if ($r['ok'] && $do === 'accept') {
                    // altes Angebot im Zwischenspeicher gilt nicht mehr
                    \delete_site_transient('mgd_kit_upd_' . str_replace('-', '_', (string) $o['entry']['product']));
                    \delete_site_transient('update_plugins');
                }
                if ($r['update']) {
                    return (string) \admin_url('admin-post.php?' . http_build_query(['action' => UpdateNow::ACTION, 'plugin' => $file, '_wpnonce' => (string) \wp_create_nonce(UpdateNow::nonceAction($file))]));
                }

                return (string) \add_query_arg(self::QUERY, !$r['ok'] ? 'box' : ($do === 'keep' ? 'keep' : ($r['message'] === LicenseChangeTexts::ACCEPTED ? 'ok' : 'hand')), $back);
            }
        } catch (\Throwable) {
        }

        return $back;
    }

    // installierte Version unter noch nicht bestätigter Fassung: Hinweis auf dem Dashboard und den MGD-Seiten, gesperrt wird nichts
    public static function notice(): void
    {
        try {
            if (!CombinedNotice::isShownHere() || !\current_user_can('manage_options') || !\current_user_can('update_plugins')) {
                return;
            }
            foreach (self::open() as $o) {
                if ($o['data']['installed']) {
                    echo '<div class="notice notice-warning"><p>' . Text::e(sprintf(LicenseChangeTexts::NOTICE, (string) $o['entry']['name'])) . ' <a href="' . Text::e(Tools::url()) . '">' . Text::e(LicenseChangeTexts::NOTICE_LINK) . '</a></p></div>';
                }
            }
        } catch (\Throwable) {
        }
    }
}
