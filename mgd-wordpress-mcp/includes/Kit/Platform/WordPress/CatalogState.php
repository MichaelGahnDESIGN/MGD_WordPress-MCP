<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Platform\WordPress;

// Status pro Karte: installiert / aktiv / Update verfügbar. Immer frisch aus WP, nie gecacht
final class CatalogState
{
    /**
     * @param list<array<string,mixed>> $items bereinigte Einträge aus Recommendations
     * @param array<string,mixed> $plugins wie get_plugins() (Datei => Header)
     * @param list<string> $active aktive Plugin-Dateien
     * @param mixed $updates site_transient update_plugins
     * @param array<string,string> $themes Theme-Ordner => Version (wp_get_themes), Vergleich ohne Groß/klein
     * @param list<string> $activeThemes Stylesheet + Template vom aktiven Theme (Child zählt fürs Eltern-Theme mit)
     * @return list<array<string,mixed>> + installed, active, installedVersion, updateFile, file, state
     */
    public static function apply(array $items, array $plugins, array $active, mixed $updates, bool $canUpdate, array $themes = [], array $activeThemes = []): array
    {
        $offers = is_object($updates) && is_array($updates->response ?? null) ? $updates->response : [];
        $out = [];
        foreach ($items as $it) {
            $it += ['installed' => false, 'active' => false, 'installedVersion' => '', 'updateFile' => ''];
            if (($it['kind'] ?? 'plugin') === 'theme') {
                $out[] = self::theme($it, $themes, $activeThemes);
                continue;
            }
            $file = self::match($it, $plugins);
            // Datei fürs An/Aus (PluginToggle)
            $it['file'] = $file;
            if ($file !== '') {
                $ver = is_array($plugins[$file]) && is_string($plugins[$file]['Version'] ?? null) ? $plugins[$file]['Version'] : '';
                $offer = is_object($offers[$file] ?? null) ? ($offers[$file]->new_version ?? '') : '';
                $it['installed'] = true;
                $it['active'] = in_array($file, $active, true);
                $it['installedVersion'] = $ver;
                // WP hält direkt nach dem Update evtl noch das alte Angebot > Version vergleichen
                if ($canUpdate && is_string($offer) && $offer !== '' && version_compare($offer, $ver, '>')) {
                    $it['updateFile'] = $file;
                } elseif ($canUpdate && !isset($offers[$file]) && is_string($it['version'] ?? null) && $it['version'] !== '' && $ver !== '' && version_compare(ltrim($it['version'], 'vV'), $ver, '>')) {
                    // Katalog kennt schon die neue Version, WP hat noch gar kein Angebot (Cache) > Knopf holt es frisch (UpdateNow)
                    $it['updateFile'] = $file;
                    $it['refresh'] = true;
                }
            }
            $it['state'] = $it['updateFile'] !== '' ? 'update' : ($it['installed'] ? 'installed' : 'available');
            $out[] = $it;
        }

        return $out;
    }

    // Theme: nur über den Ordnernamen aus dem Feed, nie Update/An-Aus hier (läuft über Design > Themes)
    private static function theme(array $it, array $themes, array $activeThemes): array
    {
        $want = array_values(array_filter((array) ($it['themeDirs'] ?? []), 'is_string'));
        $lower = [];
        foreach ($themes as $d => $v) {
            $lower[strtolower((string) $d)] = (string) $v;
        }
        $act = array_map(static fn ($d): string => strtolower((string) $d), $activeThemes);
        $hit = '';
        foreach ($want as $d) {
            if (array_key_exists($d, $lower) && ($hit === '' || in_array($d, $act, true))) {
                $hit = $d;
            }
        }
        $has = $hit !== '';
        $it['file'] = '';
        $it['updateFile'] = '';
        $it['installed'] = $has;
        $it['active'] = $has && in_array($hit, $act, true);
        $it['installedVersion'] = $has ? $lower[$hit] : '';
        $it['state'] = $has ? 'installed' : 'available';

        return $it;
    }

    /** @return array{0:array<string,string>,1:list<string>} Ordner => Version, aktive Ordner */
    public static function wpThemes(): array
    {
        $list = [];
        foreach (function_exists('wp_get_themes') ? (array) \wp_get_themes() : [] as $dir => $t) {
            $list[(string) $dir] = is_object($t) && method_exists($t, 'get') ? (string) $t->get('Version') : '';
        }
        $act = [];
        foreach (['get_stylesheet', 'get_template'] as $fn) {
            if (function_exists($fn)) {
                $act[] = (string) $fn();
            }
        }

        return [$list, array_values(array_unique($act))];
    }

    /** @param list<array<string,mixed>> $items */
    public static function fromWp(array $items): array
    {
        try {
            $plugins = self::wpPlugins();
            $active = [];
            foreach (array_keys($plugins) as $f) {
                if (function_exists('is_plugin_active') && \is_plugin_active((string) $f)) {
                    $active[] = (string) $f;
                }
            }
            $updates = function_exists('get_site_transient') ? \get_site_transient('update_plugins') : null;

            [$themes, $activeThemes] = self::wpThemes();

            return self::apply($items, $plugins, $active, $updates, \current_user_can('update_plugins'), $themes, $activeThemes);
        } catch (\Throwable) {
            return self::apply($items, [], [], null, false);
        }
    }

    /** get_plugins() mit Nachladen, ohne WP leer @return array<string,mixed> */
    public static function wpPlugins(): array
    {
        if (!function_exists('get_plugins') && defined('ABSPATH') && is_file(ABSPATH . 'wp-admin/includes/plugin.php')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        return function_exists('get_plugins') ? (array) \get_plugins() : [];
    }

    // erst über basenames aus dem Katalog, sonst Plugin-URI = Detailseite
    private static function match(array $it, array $plugins): string
    {
        foreach ((array) ($it['basenames'] ?? []) as $b) {
            if (is_string($b) && isset($plugins[$b])) {
                return $b;
            }
        }
        $url = is_string($it['url'] ?? null) ? $it['url'] : '';
        foreach ($plugins as $file => $h) {
            if ($url !== '' && is_array($h) && in_array($url, [rtrim((string) ($h['UpdateURI'] ?? ''), '/'), rtrim((string) ($h['PluginURI'] ?? ''), '/')], true)) {
                return (string) $file;
            }
        }

        return '';
    }
}
