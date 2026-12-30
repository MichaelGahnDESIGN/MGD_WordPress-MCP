<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Platform\WordPress;

use Mgd\WordPressMcp\Kit\Account\Account;
use Mgd\WordPressMcp\Kit\License\HttpPost;

// Konto verbinden (Kit 1.19): Website mit Kundenkonto auf theme.michael-gahn.de verbinden
// Logik im Kern Mgd\WordPressMcp\Kit\Account\Account, hier nur WP-Kleber (Transients, admin-post, REST)
final class AccountLink
{
    public const BASE = Account::BASE;
    public const ACTION = 'mgd_tools_account';
    public const NONCE = '_mgd_tools_account_nonce';
    public const CACHE = 'mgd_tools_account';
    public const CACHE_TTL = Account::CACHE_TTL;
    public const VERIFY_PREFIX = 'mgd_kit_verify_';
    public const VERIFY_TTL = Account::VERIFY_TTL;
    public const REST_NS = 'mgd-kit/v1';
    public const STATE_AJAX = 'mgd_tools_account_state';

    private static ?HttpPost $http = null;

    // Tests
    public static function useHttp(?HttpPost $h): void
    {
        self::$http = $h;
    }

    /** erstes MGD-Plugin mit Schlüssel @return array{product:string,install_id:string,key:string}|null */
    public static function credentials(): ?array
    {
        return self::all()[0] ?? null;
    }

    /** alle MGD-Plugins mit Schlüssel + automatischen Updates an, Reihenfolge wie MGD Tools @return list<array{product:string,install_id:string,key:string}> */
    public static function all(): array
    {
        $prods = [];
        foreach (Tools::entries() as $e) {
            if ($e['install'] instanceof \Closure) {
                $prods[] = (string) $e['product'];
            }
        }
        // Add-ons ohne eigene Zeile (nur Install-Client gestartet) hinten dran
        $boot = $GLOBALS[InstallBoot::GLOBAL_KEY] ?? [];
        foreach (is_array($boot) ? array_keys($boot) : [] as $p) {
            $prods[] = (string) $p;
        }
        $out = [];
        foreach (array_unique($prods) as $product) {
            $raw = \get_option('mgd_install_' . str_replace('-', '_', $product), '');
            $st = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : null);
            $c = is_array($st) ? Account::credentials($st, $product) : null;
            if ($c !== null) {
                $out[] = $c;
            }
        }

        return $out;
    }

    // irgendein MGD-Plugin hat automatische Updates an
    private static function waiting(): bool
    {
        foreach (Tools::entries() as $e) {
            if (!$e['install'] instanceof \Closure) {
                continue;
            }
            $raw = \get_option('mgd_install_' . str_replace('-', '_', (string) $e['product']), '');
            $st = is_string($raw) ? json_decode($raw, true) : $raw;
            if (Account::reports(is_array($st) ? $st : [])) {
                return true;
            }
        }

        return false;
    }

    // Kern-Schlüssel > Transient: account = mgd_tools_account, verify_<id> = mgd_kit_verify_<id>
    private static function key(string $k): string
    {
        return $k === Account::CACHE ? self::CACHE : 'mgd_kit_' . $k;
    }

    public static function core(): Account
    {
        $all = self::all();

        return new Account(
            $all[0] ?? null,
            static function (string $k): mixed {
                $v = \get_transient(self::key($k));

                return $v === false ? null : $v;
            },
            static function (string $k, mixed $v, int $ttl): void {
                \set_transient(self::key($k), $v, $ttl);
            },
            static function (string $k): void {
                \delete_transient(self::key($k));
            },
            self::$http,
            'MGD-Kit/' . \Mgd\WordPressMcp\Kit\KitInfo::VERSION,
            self::waiting(),
            array_slice($all, 1, 30)
        );
    }

    /** @return array{state:string,name:?string} */
    public static function status(bool $fresh = false): array
    {
        $st = self::core()->status($fresh);
        if ($st['state'] === 'connected') {
            // gerade verbunden > automatische Updates sofort statt nach der Wartezeit
            foreach (ToolsPages::installClients() as $c) {
                if ($c->accountConnected()) {
                    \delete_site_transient('mgd_kit_upd_' . str_replace('-', '_', $c->product()));
                }
            }
        }

        return $st;
    }

    public static function connect(): array
    {
        return self::core()->connect();
    }

    public static function disconnect(): bool
    {
        return self::core()->disconnect();
    }

    // Stand fürs Verbinden-Fenster abfragen (Kit 1.27), frisch vom Server, nur Admin
    public static function stateAjax(): void
    {
        if (!\current_user_can('manage_options') || \wp_verify_nonce((string) ($_POST['n'] ?? ''), self::STATE_AJAX) === false) {
            \wp_send_json(['state' => ''], 403);
        }
        \wp_send_json(['state' => self::status(true)['state']]);
    }

    // REST-Prüfpfad für den Rückruf, liefert nur ein gerade erzeugtes Prüfwort
    public static function restRoute(): void
    {
        \register_rest_route(self::REST_NS, '/verify/(?P<id>[a-f0-9]{32})', [
            'methods' => 'GET',
            'permission_callback' => '__return_true',
            'callback' => static function ($req) {
                return self::verifyAnswer((string) $req['id']);
            },
        ]);
    }

    /** @return array{mgd_verify:string}|\WP_Error */
    public static function verifyAnswer(string $id): mixed
    {
        $a = Account::verifyAnswer($id, static function (string $k): mixed {
            $v = \get_transient(self::key($k));

            return $v === false ? null : $v;
        });
        if ($a === null) {
            return class_exists('WP_Error') ? new \WP_Error('mgd_not_found', 'Not found', ['status' => 404]) : ['mgd_verify' => ''];
        }

        return $a;
    }

    /**
     * Rückruf ohne REST: /?mgd_verify=<id> ganz früh auf init (Shield & Co. sperren anonyme REST-Abrufe, Befund A24)
     * antwortet nur mit gültigem Prüfwort, sonst läuft die Seite normal weiter
     */
    public static function earlyAnswer(): void
    {
        $id = $_GET['mgd_verify'] ?? null;
        if (!is_string($id) || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            return;
        }
        $a = self::verifyAnswer($id);
        if (!is_array($a) || ($a['mgd_verify'] ?? '') === '' || headers_sent()) {
            return;
        }
        \nocache_headers();
        header('Content-Type: application/json; charset=utf-8');
        header('X-Robots-Tag: noindex');
        echo (string) json_encode($a, JSON_UNESCAPED_SLASHES);
        exit;
    }

    // admin-post: verbinden (neuer Tab > Weiterleitung) oder trennen (zurück zur Übersicht)
    public static function handle(): void
    {
        if (!\current_user_can('manage_options') || \wp_verify_nonce((string) ($_POST[self::NONCE] ?? ''), self::ACTION) === false) {
            \wp_die(\esc_html(ToolsTexts::RETRY), '', ['response' => 403]);
        }
        $do = (string) ($_POST['do'] ?? '');
        if ($do === 'connect') {
            $r = self::connect();
            if (isset($r['url'])) {
                // feste Adresse theme.michael-gahn.de, kein wp_safe_redirect (fremder Host)
                \nocache_headers();
                header('Referrer-Policy: no-referrer');
                header('Location: ' . $r['url'], true, 303);
                exit;
            }
            \wp_die(\esc_html((string) $r['error']), \esc_html(ToolsTexts::ACC_TITLE), ['response' => 200, 'back_link' => true]);
        }
        $ok = $do === 'disconnect' && self::disconnect();
        \wp_safe_redirect(\add_query_arg(['mgd_acc' => $ok ? 'off' : 'fail'], Tools::url()));
        exit;
    }
}
