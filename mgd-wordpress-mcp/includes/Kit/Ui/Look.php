<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Ui;

use Mgd\WordPressMcp\Kit\Support\Text;

// Einheitliches MGD-Aussehen (Kit 1.21): Tokens + Bausteine + Umschalter Automatisch/Hell/Dunkel, Doku > docs/DESIGN-KONZEPT.md
final class Look
{
    public const ASSETS = __DIR__ . '/assets/';
    public const LABEL = 'Darstellung';
    public const MODES = ['auto' => 'Automatisch', 'light' => 'Hell', 'dark' => 'Dunkel'];

    /** Tokens + Bausteine als ein CSS-Text */
    public static function css(): string
    {
        return (string) @file_get_contents(self::ASSETS . 'mgd-tokens.css') . "\n" . (string) @file_get_contents(self::ASSETS . 'mgd-ui.css');
    }

    public static function js(): string
    {
        return (string) @file_get_contents(self::ASSETS . 'mgd-mode.js');
    }

    // inline ohne </ durchzulassen, $extraCss = eigenes CSS des Systems (WP/JTL)
    public static function inline(string $extraCss = ''): string
    {
        return '<style>' . str_replace('</', '', self::css() . "\n" . $extraCss) . '</style>'
            . '<script>' . str_replace('</', '<\/', self::js()) . '</script>';
    }

    // Kette-Icon für die Konto-Karte, inline, keine fremden Dateien
    public static function linkIcon(): string
    {
        return '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false">'
            . '<path d="M10 13a5 5 0 0 0 7.07 0l3-3a5 5 0 0 0-7.07-7.07l-1.5 1.5"/><path d="M14 11a5 5 0 0 0-7.07 0l-3 3a5 5 0 0 0 7.07 7.07l1.5-1.5"/></svg>';
    }

    // Umschalter im Kopf, Zustand setzt mgd-mode.js
    public static function modeSwitch(): string
    {
        $b = '';
        foreach (self::MODES as $k => $label) {
            $b .= '<button type="button" data-mgd-mode="' . $k . '" aria-pressed="' . ($k === 'auto' ? 'true' : 'false') . '">' . Text::e($label) . '</button>';
        }

        return '<div class="mgd-ui-mode" role="group" aria-label="' . Text::e(self::LABEL) . '">' . $b . '</div>';
    }
}
