<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Platform\WordPress;

use Mgd\WordPressMcp\Kit\License\{FreeLicense, FreeLicenseView};

// Free-Lizenz in MGD Tools > Lizenz (Kit 1.22): immer da, ohne Opt-in. Eine Zeile je MGD-Plugin mit Install-Client
// Voller Schlüssel NUR per Ajax (manage_options + Nonce), nie im HTML
final class FreeLicenseCard
{
    public const AJAX = 'mgd_tools_free_key';
    public const PARAM = 'mgd_ref';

    /** Zustand vom Install-Client des Plugins (gleiche Option, egal welche Kit-Kopie) @return array<string,mixed> */
    public static function state(string $product): array
    {
        $raw = \get_option('mgd_install_' . str_replace('-', '_', $product), '');
        $st = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : null);

        return is_array($st) ? $st : [];
    }

    public static function domain(): string
    {
        return strtolower((string) \wp_parse_url((string) \home_url(), PHP_URL_HOST));
    }

    /** @return list<array{product:string,name:string,domain:string,installId:string,lastPing:int,state:string,mask:string}> */
    public static function rows(): array
    {
        $out = [];
        $domain = self::domain();
        foreach (Tools::entries() as $e) {
            if (!$e['install'] instanceof \Closure) {
                continue;
            }
            $out[] = FreeLicense::describe(self::state((string) $e['product']), (string) $e['product'], Tools::shortName((string) $e['name']), $domain);
        }

        return $out;
    }

    // Karte + Skript, der Pro-Teil (Satz oder Status-Karte) kommt in ToolsView darunter
    public static function html(string $nonce): string
    {
        $req = self::request($nonce);

        return FreeLicenseView::html(self::rows(), self::domain(), $req) . FreeLicenseView::script($req);
    }

    /** @return array{url:string,fields:array<string,string>,param:string,reply:string,btn:string} */
    public static function request(string $nonce): array
    {
        return [
            'url' => (string) \admin_url('admin-ajax.php'),
            'fields' => ['action' => self::AJAX, '_wpnonce' => $nonce],
            'param' => self::PARAM,
            'reply' => 'json',
            'btn' => 'button mgd-ui-btn',
        ];
    }

    /** Produkt aus "free:<produkt>", nur bekannte MGD-Plugins, sonst '' */
    public static function productOf(string $ref): string
    {
        if (!str_starts_with($ref, 'free:')) {
            return '';
        }
        $p = substr($ref, 5);
        foreach (Tools::entries() as $e) {
            if ($e['install'] instanceof \Closure && (string) $e['product'] === $p && preg_match(FreeLicense::PRODUCT_RE, $p) === 1) {
                return $p;
            }
        }

        return '';
    }

    // Ajax: Nonce + manage_options, Antwort nicht cachen
    public static function ajax(): void
    {
        \check_ajax_referer(self::AJAX);
        if (!\current_user_can('manage_options')) {
            \wp_send_json_error(null, 403);
        }
        \nocache_headers();
        $product = self::productOf(is_string($_POST[self::PARAM] ?? null) ? (string) \wp_unslash($_POST[self::PARAM]) : '');
        $key = $product !== '' ? FreeLicense::key(self::state($product)) : '';
        $key === '' ? \wp_send_json_error(null, 404) : \wp_send_json_success(['key' => $key]);
    }
}
