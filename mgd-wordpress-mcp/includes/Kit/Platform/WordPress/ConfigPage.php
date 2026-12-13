<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Platform\WordPress;

use Mgd\WordPressMcp\Kit\Config\{ConfigAdapter, ConfigFile, ConfigService, ConfigTexts, OptionCatalog, StrictJson};

// MGD Tools > Konfiguration: Export, Import mit Vorschau, Snapshots (Kit 1.26)
// Plugin meldet sich mit Setup::config(), neuester Kit-Stand zeigt die Seite. Rechte: manage_options + Nonce bei jedem Schritt
final class ConfigPage
{
    public const PAGE = 'mgd-tools-config';
    public const KEY = 'config';
    public const CAP = 'manage_options';
    private const PREVIEW_TTL = 900;

    /**
     * Produkt anmelden. $catalogFile = config/optionen.json des Plugins, $optionName = Option mit den Einstellungen
     * $allows fn(string $berechtigung): bool (Pro), $sanitize fn(array): ?array (Bereinigung des Plugins)
     */
    public static function register(string $product, string $name, string $platform, string $version, string $catalogFile, string $optionName, ?\Closure $allows = null, ?\Closure $sanitize = null): bool
    {
        if (preg_match(Setup::PRODUCT_RE, $product) !== 1 || preg_match('/^[A-Za-z0-9_]{1,80}$/D', $optionName) !== 1 || !is_file($catalogFile) || is_link($catalogFile)) {
            return false;
        }
        $json = (string) file_get_contents($catalogFile);
        $cat = OptionCatalog::fromJson($json);
        if ($cat === null || $cat->product !== $product) {
            return false;
        }
        $svc = new ConfigService($cat, new ConfigStoreWp($optionName, 'mgd_kit_config_snaps_' . str_replace('-', '_', $product)), $allows, $sanitize);
        $first = !isset($GLOBALS[Tools::GLOBAL_KEY][self::KEY][$product]);
        $GLOBALS[Tools::GLOBAL_KEY][self::KEY][$product] = ['name' => mb_substr($name, 0, 80), 'platform' => $platform, 'version' => $version, 'svc' => $svc];
        if ($first && function_exists('add_action')) {
            foreach (['export', 'import', 'apply', 'rollback'] as $op) {
                \add_action('admin_post_' . self::action($product, $op), static function () use ($product, $op): void {
                    self::handle($product, $op);
                });
            }
        }

        return true;
    }

    public static function action(string $product, string $op): string
    {
        return 'mgd_config_' . $op . '_' . str_replace('-', '_', $product);
    }

    /** @return array<string,array<string,mixed>> */
    public static function entries(): array
    {
        $out = [];
        foreach ((array) ($GLOBALS[Tools::GLOBAL_KEY][self::KEY] ?? []) as $p => $e) {
            if (is_array($e) && ($e['svc'] ?? null) instanceof ConfigAdapter && is_string($p)) {
                $out[$p] = $e;
            }
        }
        ksort($out);

        return $out;
    }

    // ---- Seite ----

    public static function page(): void
    {
        try {
            if (!\current_user_can(self::CAP)) {
                return;
            }
            $msg = ConfigTexts::message(is_string($_GET['mgd_cfg_msg'] ?? null) ? preg_replace('/[^a-z_]/', '', (string) $_GET['mgd_cfg_msg']) : '');
            $body = '';
            foreach (self::entries() as $product => $e) {
                $nonce = (string) \wp_nonce_field(self::action($product, 'x'), '_mgd_cfg_nonce', true, false);
                $body .= ConfigView::section([
                    'product' => $product, 'name' => (string) $e['name'], 'nonce' => $nonce,
                    // roh übergeben, ConfigView escaped selbst (wp_nonce_url macht sonst &amp;amp; und die Nonce fehlt)
                    'exportUrl' => (string) \admin_url('admin-post.php?action=' . self::action($product, 'export') . '&_mgd_cfg_nonce=' . \wp_create_nonce(self::action($product, 'export'))),
                    'importAction' => (string) \admin_url('admin-post.php?action=' . self::action($product, 'import')),
                    'applyAction' => (string) \admin_url('admin-post.php?action=' . self::action($product, 'apply')),
                    'rollbackAction' => (string) \admin_url('admin-post.php?action=' . self::action($product, 'rollback')),
                    'snapshots' => $e['svc']->snapshots(),
                    'preview' => self::previewFor($product),
                ]);
            }
            echo ToolsView::wrap(ConfigTexts::MENU, $msg, $body !== '' ? $body : '<p>' . \esc_html(ConfigTexts::NONE) . '</p>', ConfigTexts::INTRO, '');
        } catch (\Throwable) {
            echo PageFrame::error(ConfigTexts::MENU);
        }
    }

    // ---- Schritte (admin-post) ----

    private static function handle(string $product, string $op): void
    {
        $code = 'invalid';
        try {
            $e = self::entries()[$product] ?? null;
            $nonce = (string) ($_REQUEST['_mgd_cfg_nonce'] ?? '');
            if ($e === null || !\current_user_can(self::CAP)) {
                $code = 'cap';
            } elseif ($op === 'export') {
                if (\wp_verify_nonce($nonce, self::action($product, 'export')) === false) {
                    $code = 'nonce';
                } else {
                    self::download($product, $e);
                    return;
                }
            } elseif (\wp_verify_nonce($nonce, self::action($product, 'x')) === false) {
                $code = 'nonce';
            } else {
                $code = match ($op) {
                    'import' => self::import($product, $e),
                    'apply' => self::apply($product, $e),
                    default => self::rollback($e),
                };
            }
        } catch (\Throwable) {
            $code = 'invalid';
        }
        self::back($code);
    }

    private static function download(string $product, array $e): void
    {
        $r = $e['svc']->export($e['platform'], $e['version']);
        $name = 'mgd-config-' . $product . '-' . gmdate('Ymd-His') . '.json';
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $name . '"');
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: no-store');
        }
        echo ConfigFile::toJson($r['file']);
        exit;
    }

    private static function import(string $product, array $e): string
    {
        $f = $_FILES['mgd_config_file'] ?? null;
        if (!is_array($f) || ($f['error'] ?? 1) !== UPLOAD_ERR_OK || !is_string($f['tmp_name'] ?? null) || !is_uploaded_file($f['tmp_name'])) {
            return 'nofile';
        }
        if ((int) ($f['size'] ?? 0) > ConfigFile::MAX_BYTES) {
            return 'too_big';
        }
        $json = (string) file_get_contents($f['tmp_name'], false, null, 0, ConfigFile::MAX_BYTES + 1);
        $r = $e['svc']->previewFile($json, $e['platform']);
        if (!$r['ok']) {
            \delete_transient(self::transient($product));

            return (string) ($r['errors'][0]['code'] ?? 'invalid');
        }
        $file = ConfigFile::parse($json)['file'];
        // Vorschau 15 Minuten merken: nur der Patch und die Revision, nichts anderes
        \set_transient(self::transient($product), ['patch' => $file['options'], 'revision' => $r['revision'], 'preview' => $r], self::PREVIEW_TTL);
        self::back('', ['mgd_cfg_preview' => '1']);

        return '';
    }

    private static function apply(string $product, array $e): string
    {
        $key = self::transient($product);
        if (($_POST['mgd_config_do'] ?? '') === 'cancel') {
            \delete_transient($key);

            return 'cancelled';
        }
        $saved = \get_transient($key);
        if (!is_array($saved) || !is_array($saved['patch'] ?? null)) {
            return 'expired';
        }
        $fields = array_map('strval', array_values((array) ($_POST['fields'] ?? [])));
        \delete_transient($key);
        $r = $e['svc']->apply($saved['patch'], (string) $saved['revision'], $fields);

        return $r['ok'] ? 'applied' : (string) $r['error'];
    }

    private static function rollback(array $e): string
    {
        $r = $e['svc']->rollback(preg_replace('/[^a-z0-9-]/', '', (string) ($_POST['snapshot'] ?? '')));

        return $r['ok'] ? 'restored' : (string) $r['error'];
    }

    private static function previewFor(string $product): ?array
    {
        if (($_GET['mgd_cfg_preview'] ?? '') !== '1') {
            return null;
        }
        $s = \get_transient(self::transient($product));

        return is_array($s) && is_array($s['preview'] ?? null) ? $s['preview'] : null;
    }

    // je Nutzer und Produkt, damit zwei Admins sich nicht in die Quere kommen
    private static function transient(string $product): string
    {
        return 'mgd_cfg_' . substr(hash('sha256', $product . '|' . \get_current_user_id()), 0, 24);
    }

    private static function back(string $code, array $args = []): void
    {
        if ($code === '' && $args === []) {
            return;
        }
        if ($code !== '') {
            $args['mgd_cfg_msg'] = $code;
        }
        \wp_safe_redirect(\add_query_arg($args, \admin_url('admin.php?page=' . self::PAGE)));
        exit;
    }
}
