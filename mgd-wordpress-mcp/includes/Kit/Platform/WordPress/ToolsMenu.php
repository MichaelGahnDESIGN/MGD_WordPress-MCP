<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Platform\WordPress;

// Untermenü MGD Tools, Gruppen + roter Rahmen (Kit 1.24)
// Klassen am li (5. Feld vom Submenu), Überschriften nur per CSS, kein JS
final class ToolsMenu
{
    public const GROUPS = ['konto' => ToolsTexts::GROUP_ACCOUNT, 'plugins' => ToolsTexts::GROUP_PLUGINS, 'weitere' => ToolsTexts::GROUP_MORE];
    // body davor = stärker als CSS von älteren Kit-Kopien
    private const ROOT = 'body #adminmenu li#toplevel_page_mgd-tools';

    public static function group(string $slug): string
    {
        return match ($slug) {
            Tools::PARENT, Tools::PAGE_LICENSE => 'konto',
            Tools::PAGE_SETTINGS, Tools::PAGE_CATALOG, Tools::PAGE_CONFIG => 'weitere',
            default => 'plugins',
        };
    }

    /**
     * Klassen: mgd-sub, mgd-sub--<gruppe>, erster Punkt je Gruppe + mgd-sub--first
     * @param list<array<int,mixed>> $items schon sortiert
     * @return list<array<int,mixed>>
     */
    public static function decorate(array $items): array
    {
        $last = '';
        $out = [];
        foreach ($items as $i) {
            $g = self::group((string) ($i[2] ?? ''));
            $cls = trim((string) ($i[4] ?? ''));
            $cls = preg_replace('/\bmgd-sub\S*/', '', $cls);
            $cls = trim((string) $cls . ' mgd-sub mgd-sub--' . $g . ($g !== $last ? ' mgd-sub--first' : ''));
            $i[3] = $i[3] ?? '';
            $i[4] = $cls;
            $last = $g;
            $out[] = $i;
        }

        return $out;
    }

    // Menü CSS, Farbe aus --mgd-accent (kommt aus Accent::css)
    public static function css(): string
    {
        $m = self::ROOT;
        $sub = $m . ' .wp-submenu';
        // Rahmen roter inset-Schatten, nix verschiebt sich (auch Hover-Menü, eingeklappt, Handy)
        $css = $sub . '{background:#101113;box-shadow:inset 0 0 0 2px var(--mgd-accent);border-radius:0 0 12px 12px;padding:8px 10px 12px;margin:0;overflow:hidden}'
            . $m . '.opensub .wp-submenu,' . $m . ' .wp-not-current-submenu .wp-submenu,' . $m . '.wp-not-current-submenu .wp-submenu{border-radius:12px}'
            . $sub . ' li{margin:0}'
            // Links gleich hoch, alte Unterstreichung weg
            . $sub . ' li>a{display:block;padding:10px 12px;margin:2px 0;border-radius:8px;color:#e2e4e7;font-size:14px;font-weight:400;line-height:1.5;text-decoration:none}'
            // WP-Kern setzt beim Hover inset-Schatten links (weisser Rand) > weg
            . $sub . ' li>a:hover{background:rgba(255,255,255,.12);color:#fff;box-shadow:none}'
            . $sub . ' li>a:focus-visible{outline:2px solid #fff;outline-offset:-2px;box-shadow:none;color:#fff}'
            // aktiver Punkt weiss + fett
            . $sub . ' li.current>a,' . $sub . ' li.current>a:hover,' . $sub . ' li.current>a:focus{background:#fff;color:#1d2327;font-weight:600;text-decoration:none;box-shadow:none}'
            . $sub . ' li.current>a:focus-visible{outline:2px solid var(--mgd-accent);outline-offset:-2px}'
            // Kopf im Flyout (Menü eingeklappt)
            . $sub . ' .wp-submenu-head{background:transparent;color:#fff;font-size:14px;font-weight:700;padding:10px 12px}'
            // Zwischenüberschriften
            . $sub . ' li.mgd-sub--first::before{display:block;padding:12px 12px 6px;font-size:13px;font-weight:700;line-height:1.3;color:#b4b8bd}'
            . $sub . ' li.mgd-sub--first:not(.mgd-sub--konto){margin-top:8px;border-top:1px solid rgba(255,255,255,.16)}';
        foreach (self::GROUPS as $k => $label) {
            $t = str_replace(['\\', '"'], '', $label);
            // zweite Zeile mit leerem Alt-Text, Screenreader lesen sie nicht doppelt
            $css .= $sub . ' li.mgd-sub--first.mgd-sub--' . $k . '::before{content:"' . $t . '";content:"' . $t . '"/""}';
        }
        $css .= $m . '.wp-has-current-submenu .wp-menu-arrow div,' . $m . '.wp-has-current-submenu .wp-menu-arrow{background:var(--mgd-accent)}';

        return $css;
    }
}
