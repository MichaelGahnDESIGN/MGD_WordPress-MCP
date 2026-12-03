<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Ui;

// Primärfarbe für alle MGD-Plugins (Kit 1.17), rein + testbar. Standard MGD-Rot aus design/tokens.json
// Kontrast nach WCAG: Schrift auf der Farbe hell/dunkel automatisch, Links auf Weiß notfalls abgedunkelt
final class Accent
{
    public const DEFAULT = '#ce1517';
    public const DARK_TEXT = '#1d2327';
    public const HEX_RE = '/^#[0-9a-f]{6}$/D';
    public const MIN_TEXT = 4.5;
    // WP-Admin-Hintergrund, Links stehen meist darauf
    public const ADMIN_BG = '#f0f0f1';

    /** nur #rrggbb (klein), sonst null */
    public static function clean(mixed $v): ?string
    {
        if (!is_string($v)) {
            return null;
        }
        $v = strtolower(trim($v));

        return preg_match(self::HEX_RE, $v) === 1 ? $v : null;
    }

    public static function luminance(string $hex): float
    {
        $c = array_map(static fn (string $p): float => hexdec($p) / 255, str_split(substr($hex, 1), 2));
        $c = array_map(static fn (float $x): float => $x <= 0.04045 ? $x / 12.92 : (($x + 0.055) / 1.055) ** 2.4, $c);

        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }

    public static function contrast(string $a, string $b): float
    {
        $la = self::luminance($a);
        $lb = self::luminance($b);

        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    // Schrift auf der Farbe: was besser lesbar ist
    public static function onAccent(string $hex): string
    {
        $w = self::contrast($hex, '#ffffff');
        $d = self::contrast($hex, self::DARK_TEXT);
        if ($w >= self::MIN_TEXT || $d >= self::MIN_TEXT) {
            return $w >= $d ? '#ffffff' : self::DARK_TEXT;
        }

        // Mittelgrau: weder Weiß noch #1d2327 reicht, dann das bessere von Weiß und Schwarz (Befund Prüfung)
        return $w >= self::contrast($hex, '#000000') ? '#ffffff' : '#000000';
    }

    // Link auf weißem Grund: so lange dunkler, bis 4.5:1 erreicht ist
    public static function textOnWhite(string $hex): string
    {
        $c = $hex;
        for ($i = 0; $i < 20 && self::contrast($c, self::ADMIN_BG) < self::MIN_TEXT; ++$i) {
            $c = self::shade($c, 0.85);
        }

        return $c;
    }

    public static function tooLight(string $hex): bool
    {
        return self::contrast($hex, self::ADMIN_BG) < self::MIN_TEXT;
    }

    /** $f < 1 dunkler, > 1 heller (Richtung Weiß) */
    public static function shade(string $hex, float $f): string
    {
        $out = '#';
        foreach (str_split(substr($hex, 1), 2) as $p) {
            $v = hexdec($p);
            $v = $f < 1 ? $v * $f : $v + (255 - $v) * ($f - 1);
            $out .= sprintf('%02x', max(0, min(255, (int) round($v))));
        }

        return $out;
    }

    // Hover: weiße Schrift > dunkler (Kontrast steigt), dunkle Schrift > heller
    public static function hover(string $hex): string
    {
        return self::onAccent($hex) === '#ffffff' ? self::shade($hex, 0.85) : self::shade($hex, 1.15);
    }

    // Flächen im MGD-Bereich (aus design/tokens.json), gegen die gemessen wird
    private const UI_BG = ['light' => '#ffffff', 'dark' => '#111214'];
    private const UI_WORST = ['light' => '#f0f0f1', 'dark' => '#232428'];

    /** $t = Anteil von $a (0..1) */
    public static function mix(string $a, string $b, float $t): string
    {
        $pa = str_split(substr($a, 1), 2);
        $pb = str_split(substr($b, 1), 2);
        $out = '#';
        for ($i = 0; $i < 3; ++$i) {
            $out .= sprintf('%02x', (int) round(hexdec($pa[$i]) * $t + hexdec($pb[$i]) * (1 - $t)));
        }

        return $out;
    }

    // so lange heller/dunkler bis $min gegen $bg erreicht ist, Richtung je nach Fläche
    private static function until(string $hex, string $bg, float $min): string
    {
        $f = self::luminance($bg) > 0.5 ? 0.85 : 1.15;
        $c = $hex;
        for ($i = 0; $i < 40 && self::contrast($c, $bg) < $min; ++$i) {
            $c = self::shade($c, $f);
        }

        return $c;
    }

    /**
     * Eigene Primärfarbe für Knöpfe, Schilder, Links im MGD-Bereich (Befund N1)
     * hell = genau die Farbe, dunkel nur so weit heller wie nötig
     *
     * @return array{light: array<string,string>, dark: array<string,string>}
     */
    public static function ui(string $hex): array
    {
        $a = self::clean($hex) ?? self::DEFAULT;
        $out = [];
        foreach (['light', 'dark'] as $m) {
            $bg = self::UI_BG[$m];
            // Knopf im Dunkeln min. 3:1 zur Karte, hell bleibt die Wahl
            $acc = $m === 'light' ? $a : self::until($a, $bg, 3.0);
            $sub = self::mix($acc, $bg, $m === 'light' ? 0.12 : 0.22);
            $out[$m] = [
                'accent' => $acc,
                'hover' => self::hover($acc),
                'on' => self::onAccent($acc),
                'subtle' => $sub,
                'text' => self::until($acc, $sub, self::MIN_TEXT),
                'link' => self::until($acc, self::UI_WORST[$m], self::MIN_TEXT),
            ];
        }

        return $out;
    }

    /** @param array<string,string> $v */
    private static function uiVars(array $v): string
    {
        return '--mgd-ui-accent:' . $v['accent'] . ';--mgd-ui-accent-hover:' . $v['hover'] . ';--mgd-ui-on-accent:' . $v['on']
            . ';--mgd-ui-accent-subtle:' . $v['subtle'] . ';--mgd-ui-accent-text:' . $v['text'] . ';--mgd-tools-link:' . $v['link'];
    }

    /** CSS-Variablen + Menüblock MGD Tools, alle Werte vorher geprüft */
    public static function css(?string $hex): string
    {
        $a = self::clean($hex) ?? self::DEFAULT;
        $on = self::onAccent($a);
        $h = self::hover($a);
        $t = self::textOnWhite($a);
        $m = '#adminmenu li#toplevel_page_mgd-tools';

        $onH = self::onAccent($h);

        return ':root{--mgd-accent:' . $a . ';--mgd-accent-hover:' . $h . ';--mgd-on-accent:' . $on . ';--mgd-on-accent-hover:' . $onH . ';--mgd-accent-text:' . $t . '}'
            // Menüpunkt immer als Block in der Primärfarbe (Wunsch Michael, wie "Multichannel")
            . $m . '>a.menu-top,' . $m . '>a.menu-top:focus{background:var(--mgd-accent);color:var(--mgd-on-accent);font-weight:600}'
            . $m . '>a.menu-top:hover{background:var(--mgd-accent-hover);color:var(--mgd-on-accent-hover)}'
            . $m . '>a.menu-top:hover .wp-menu-name,' . $m . '>a.menu-top:hover .wp-menu-image:before{color:var(--mgd-on-accent-hover)!important}'
            . $m . '>a.menu-top .wp-menu-name{color:var(--mgd-on-accent)}'
            . $m . ' .wp-menu-image img{opacity:1}' . $m . ' .wp-menu-image:before{color:var(--mgd-on-accent)!important}'
            . $m . '>a.menu-top:focus-visible{outline:2px solid var(--mgd-on-accent);outline-offset:-4px}'
            // Untermenü dunkel, aktiver Punkt fett+unterstrichen (kein Balken links mehr)
            . $m . ' .wp-submenu{background:#1d2327}'
            . $m . ' .wp-submenu li.current a,' . $m . ' .wp-submenu li a:focus{color:#fff;font-weight:600;text-decoration:underline;text-underline-offset:3px}'
            . $m . ' .wp-submenu a:hover{color:#fff}' . $m . ' .wp-submenu li a:focus-visible{outline:2px solid #fff;outline-offset:-2px}'
            . $m . '.wp-has-current-submenu .wp-menu-arrow div,' . $m . '.wp-has-current-submenu .wp-menu-arrow{background:var(--mgd-accent)}'
            // MGD-Seiten: Hauptknopf + Links in der Primärfarbe
            . '.mgd-tools .button-primary,.mgd-tools .button-primary:focus{background:var(--mgd-accent);border-color:var(--mgd-accent);color:var(--mgd-on-accent)}'
            . '.mgd-tools .button-primary:hover{background:var(--mgd-accent-hover);border-color:var(--mgd-accent-hover);color:var(--mgd-on-accent-hover)}'
            // in .mgd-ui ist --mgd-accent-text = Schrift AUF Rot (weiss) > Linkfarbe nehmen
            . '.mgd-tools a:not(.button):not(.mgd-kit-catalog__button):not(.mgd-ui-btn){color:var(--mgd-tools-link, var(--mgd-ui-accent-text, var(--mgd-accent-text)))}'
            . self::uiCss($a);
    }

    // MGD-Bausteine (.mgd-ui) in der eigenen Farbe, MGD-Rot lässt die Tokens wie sie sind
    private static function uiCss(string $a): string
    {
        if ($a === self::DEFAULT) {
            return '';
        }
        $u = self::ui($a);
        $s = 'body .mgd-tools.mgd-ui';
        $d = self::uiVars($u['dark']);

        return $s . '{' . self::uiVars($u['light']) . '}'
            . $s . '[data-mgd-theme="dark"]{' . $d . '}'
            . '@media (prefers-color-scheme: dark){' . $s . ':not([data-mgd-theme="light"]){' . $d . '}}';
    }
}
