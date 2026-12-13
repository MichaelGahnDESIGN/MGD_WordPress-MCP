<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Ui;

use Mgd\WordPressMcp\Kit\Support\Text;

// Seitenrahmen für alle Kit-Seiten (WP, JTL), Kopf überall gleich: Logo-Kachel, Titel, Satz, Hell/Dunkel, Hauptknopf
// Shopware baut den gleichen Kopf im Vue-Template nach (mgd-kit.js), Doku > docs/PLUGIN-BAUKASTEN.md
final class PageFrame
{
    public const MARK_SIZE = 44;

    /** MGD-M als Kachel, inline SVG (kein externes Bild), weiss auf MGD-Rot */
    public static function mark(int $size = self::MARK_SIZE): string
    {
        return '<svg class="mgd-tools-mark mgd-ui-mark" width="' . $size . '" height="' . $size . '" viewBox="0 0 32 32" aria-hidden="true" focusable="false"><rect width="32" height="32" rx="7" fill="#ce1517"/>'
            . '<path d="M7 23V9h3l6 7.5L22 9h3v14h-3v-9l-6 7.4L10 14v9z" fill="#ffffff"/></svg>';
    }

    /** Kopf, $actions = fertiges HTML (z. B. Jetzt prüfen), kommt hinter den Umschalter */
    public static function head(string $title, string $intro = '', string $actions = ''): string
    {
        return '<header class="mgd-tools-head mgd-ui-head">' . self::mark()
            . '<div class="mgd-tools-head__text mgd-ui-head__text"><h1>' . Text::e($title) . '</h1>' . ($intro !== '' ? '<p>' . Text::e($intro) . '</p>' : '') . '</div>'
            . '<div class="mgd-tools-head__action mgd-ui-head__actions">' . Look::modeSwitch() . $actions . '</div></header>';
    }

    /** Rahmen auf, $classes = Klassen vom System (WP: wrap …, JTL: mgd-kit-jtl), $afterHead = z. B. wp-header-end */
    public static function open(string $classes, string $title, string $intro = '', string $actions = '', string $afterHead = ''): string
    {
        return '<div class="' . Text::e(trim($classes . ' mgd-ui')) . '">' . self::head($title, $intro, $actions) . $afterHead;
    }

    public static function close(): string
    {
        return '</div>' . Busy::script();
    }

    /** ganzer Rahmen, $body = fertiges HTML oder Funktion die HTML liefert */
    public static function render(string $classes, string $title, string $intro, string|\Closure $body, string $actions = '', string $afterHead = ''): string
    {
        $html = $body instanceof \Closure ? (string) $body() : $body;

        return self::open($classes, $title, $intro, $actions, $afterHead) . $html . self::close();
    }
}
