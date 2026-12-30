<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Platform\WordPress;

use Mgd\WordPressMcp\Kit\Install\{CallbackStore, Factory};

// Befund A19e: inaktive MGD-Plugins laden ihren Updater nicht > WP kennt kein Angebot, Aktualisieren tat nix
// Der Besitzer von MGD Tools meldet für sie Updater an (Angebot + geprüfter Download), nur wenn automatische Updates auf dieser Seite laufen. Nie eine Anmeldung für inaktive
final class InactiveUpdates
{
    /** @var list<Updater> */
    private static array $done = [];

    /**
     * @param list<array<string,mixed>> $items Katalog-Einträge nach CatalogState (file, active, installed, updateProduct)
     * @param array<string,mixed> $plugins get_plugins()
     * @param list<string> $own Dateien der aktiven Kit-Plugins (haben eigenen Updater)
     * @return list<array{file:string,product:string,version:string}>
     */
    public static function candidates(array $items, array $plugins, array $own): array
    {
        $out = [];
        foreach ($items as $it) {
            $file = is_string($it['file'] ?? null) ? $it['file'] : '';
            $product = is_string($it['updateProduct'] ?? null) ? $it['updateProduct'] : '';
            $h = $plugins[$file] ?? null;
            $ver = is_array($h) && is_string($h['Version'] ?? null) ? $h['Version'] : '';
            // Katalog nicht signiert > nur Plugins mit MGD-Kopf, nie fremde
            if ($file === '' || $product === '' || ($it['active'] ?? true) !== false || in_array($file, $own, true)
                || !PluginToggle::mgdHeader($h) || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $product) !== 1
                || preg_match('/^\d{1,5}\.\d{1,5}\.\d{1,5}$/D', $ver) !== 1) {
                continue;
            }
            $out[$file] = ['file' => $file, 'product' => $product, 'version' => $ver];
        }

        return array_values($out);
    }

    /** aus Tools::hooks (nur Besitzer), Admin mit Update-Recht oder WP-Cron. Wirft nie @return list<Updater> */
    public static function register(string $owner): array
    {
        if (self::$done !== []) {
            return self::$done;
        }
        try {
            $rec = Tools::local($owner);
            if ($rec === null || !self::siteReady()) {
                return [];
            }
            $own = array_values(array_map(static fn (array $e): string => (string) $e['basename'], Tools::entries()));
            $plugins = CatalogState::wpPlugins();
            foreach (self::candidates(CatalogState::fromWp($rec->load()['items']), $plugins, $own) as $c) {
                $u = self::updater($c['file'], $c['product'], $c['version'], (string) ($plugins[$c['file']]['Name'] ?? ''));
                if ($u !== null) {
                    $u->register();
                    self::$done[] = $u;
                }
            }
        } catch (\Throwable) {
        }

        return self::$done;
    }

    // mindestens ein aktives MGD-Plugin mit laufenden automatischen Updates (Schalter an + Konto)
    private static function siteReady(): bool
    {
        foreach (ToolsPages::installClients() as $c) {
            if ($c->autoReady()) {
                return true;
            }
        }

        return false;
    }

    // Install-Client im Modus "nur öffentliche Datei" > sendet nie Kennung oder Domain
    public static function updater(string $file, string $product, string $version, string $name): ?Updater
    {
        try {
            $store = new CallbackStore(static fn (): string => '', static function (string $v): void {
            });
            // zuletzt als verändert erkannt (als es noch aktiv war) > auch inaktiv kein automatisches Update
            $s = json_decode((string) \get_option(DailyCron::STATE_OPT_PREFIX . str_replace('-', '_', $product), ''), true);
            if (is_array($s) && ($s['version'] ?? '') === $version && ($s['integrity'] ?? '') === \Mgd\WordPressMcp\Kit\License\DailyCheck::CHANGED) {
                return null;
            }
            // von uns angepasstes Paket ohne Update-Vereinbarung bleibt auch inaktiv wie es ist (Signatur ist hier egal, im Zweifel nix anbieten)
            if (defined('WP_PLUGIN_DIR') && \Mgd\WordPressMcp\Kit\License\CustomPackage::resetWarn(constant('WP_PLUGIN_DIR') . '/' . \dirname($file)) !== '') {
                return null;
            }
            $host = function_exists('home_url') ? strtolower((string) \wp_parse_url(\home_url(), PHP_URL_HOST)) : '';
            $c = Factory::create($store, $product, 'wordpress', $version, $host, true);

            return new Updater($c, $file, $version, $name);
        } catch (\Throwable) {
            return null;
        }
    }

    // Tests
    public static function reset(): void
    {
        self::$done = [];
    }
}
