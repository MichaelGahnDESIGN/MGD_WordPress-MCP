<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Platform\WordPress;

use Mgd\WordPressMcp\Kit\Support\Text;
use Mgd\WordPressMcp\Kit\Ui\PageFrame as UiFrame;

// Seitenrahmen WP (Kit 1.22): alle Seiten unter MGD Tools gleich, wp-header-end direkt nach dem Kopf (B3)
// > WP schiebt fremde Admin-Hinweise unter den Kopf statt hinein
final class PageFrame
{
    public const CLASSES = 'wrap mgd-kit-dash mgd-tools';
    public const HEADER_END = '<hr class="wp-header-end">';
    public const INTRO_MAX = 200;

    public static function open(string $title, string $intro = '', string $actions = '', string $message = ''): string
    {
        $out = ToolsView::style() . UiFrame::open(self::CLASSES, $title, $intro, $actions, self::HEADER_END);

        if ($message === '') {
            return $out;
        }
        $tone = self::tone($message);

        // Fehler sagt der Screenreader sofort an (alert), alles andere höflich (status)
        return $out . '<div class="mgd-kit-message mgd-kit-message--' . $tone . '" role="' . ($tone === 'error' ? 'alert' : 'status') . '"><p>' . Text::e($message) . '</p></div>';
    }

    // Farbe der Rückmeldung: Fehler rot, geklappt grün, sonst blau (Hinweis)
    public static function tone(string $message): string
    {
        if (preg_match('/nicht geklappt|nicht richtig|nicht erreichbar|fehlgeschlagen|Fehler|Bitte lade die Seite neu/u', $message) === 1) {
            return 'error';
        }

        return preg_match('/gespeichert|entfernt|geprüft|installiert|aktiviert|deaktiviert|verbunden|getrennt|aktualisiert/u', $message) === 1 ? 'ok' : 'info';
    }

    public static function close(): string
    {
        return UiFrame::close();
    }

    /** $body = fertiges HTML (escaped) oder Funktion die HTML liefert */
    public static function render(string $title, string|\Closure $body, string $intro = '', string $actions = '', string $message = ''): string
    {
        $html = $body instanceof \Closure ? (string) $body() : $body;

        return self::open($title, $intro, $actions, $message) . $html . self::close();
    }

    // Fehlerseite auch im Rahmen, nie den Admin killen
    public static function error(string $title = ToolsTexts::MENU): string
    {
        try {
            return self::render($title, '<section class="mgd-kit-section mgd-ui-card"><p>' . ToolsTexts::ERROR . '</p></section>');
        } catch (\Throwable) {
            return '<div class="wrap"><h1>' . Text::e($title) . '</h1>' . self::HEADER_END . '<p>' . ToolsTexts::ERROR . '</p></div>';
        }
    }

    /** Jetzt prüfen im Kopf jeder Seite, schickt an die Übersicht (die prüft) */
    public static function check(): string
    {
        if (!function_exists('wp_nonce_field')) {
            return '';
        }

        return ToolsView::checkForm((string) \wp_nonce_field(Tools::CHECK_ACTION, Tools::NONCE, true, false), Tools::url());
    }

    /**
     * Einstellungsseite eines Plugins unter MGD Tools. frame an = Kit baut den Rahmen, Plugin liefert nur den Inhalt
     * frame aus = Plugin-Seite wie bisher, nur wp-header-end wird nachgetragen falls es fehlt (B3 ohne Plugin-Update)
     * @param array{frame?:bool,intro?:string} $settings
     */
    public static function plugin(callable $render, string $name, array $settings): \Closure
    {
        $frame = ($settings['frame'] ?? false) === true;
        $intro = (string) ($settings['intro'] ?? '');

        return static function () use ($render, $name, $frame, $intro): void {
            ob_start();
            try {
                $render();
            } finally {
                $html = (string) ob_get_clean();
                echo $frame ? self::render($name, $html, $intro !== '' ? $intro : sprintf(ToolsTexts::PLUGIN_INTRO, $name), self::check()) : self::ensureHeaderEnd($html);
            }
        };
    }

    // wp-header-end fehlt > hinter den Kopf (header um die h1) bzw. hinter die erste h1, ohne h1 bleibt alles wie es ist
    public static function ensureHeaderEnd(string $html): string
    {
        if (str_contains($html, 'wp-header-end')) {
            return $html;
        }
        $h1 = stripos($html, '<h1');
        if ($h1 === false) {
            return $html;
        }
        // nur der header, in dem die h1 wirklich steckt
        $head = strripos(substr($html, 0, $h1), '<header');
        $headEnd = $head !== false ? stripos($html, '</header>', $head) : false;
        if ($headEnd !== false && $headEnd > $h1) {
            $at = $headEnd + strlen('</header>');
        } else {
            $end = stripos($html, '</h1>', $h1);
            if ($end === false) {
                return $html;
            }
            $at = $end + strlen('</h1>');
        }

        return substr($html, 0, $at) . self::HEADER_END . substr($html, $at);
    }
}
