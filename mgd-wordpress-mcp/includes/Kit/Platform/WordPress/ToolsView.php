<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Platform\WordPress;

use Mgd\WordPressMcp\Kit\Ui\Look;
use Mgd\WordPressMcp\Kit\Ui\PageFrame as UiFrame;
use Mgd\WordPressMcp\Kit\License\LicenseClient;
use Mgd\WordPressMcp\Kit\Support\Text;

// HTML für MGD Tools, ohne WP-Aufrufe außer current_user_can (testbar). Alles escaped
final class ToolsView
{
    /**
     * @param list<array<string,mixed>> $rows aus ToolsPages::rows
     * @param array<string,string> $installs Plugin-Name => fertiges Formular (Install-Client)
     */
    public static function overview(array $rows, string $nonceField, string $message = '', array $installs = [], string $licChecked = '', string $installAll = '', string $account = '', string $licenseChange = ''): string
    {
        if (!\current_user_can('manage_options')) {
            return '';
        }
        $h = '';
        foreach (ToolsTexts::COLS as $c) {
            $h .= '<th scope="col">' . Text::e($c) . '</th>';
        }
        $body = '';
        foreach ($rows as $r) {
            $body .= self::row($r);
        }
        $check = self::checkForm($nonceField);
        $table = '<table class="mgd-tools-table mgd-ui-table"><thead><tr>' . $h . '</tr></thead><tbody>' . $body . '</tbody></table>'
            . ($licChecked !== '' ? '<p class="mgd-tools-lic-checked">' . Text::e(sprintf(ToolsTexts::LIC_CHECKED, $licChecked)) . '</p>' : '');
        // Konto-Karte ganz oben (Wunsch Michael 03.12.)
        $out = $account . ($licenseChange !== '' ? self::section('licchange', ToolsTexts::LICENSE_CHANGE, $licenseChange) : '') . self::section('updates', ToolsTexts::OVERVIEW_H1, $table);
        if ($installs !== []) {
            $in = '';
            foreach ($installs as $name => $form) {
                // Formular kommt fertig + escaped aus dem Install-Client
                $in .= '<h3>' . Text::e((string) $name) . '</h3>' . $form;
            }
            // ein Schalter für alle (Kit 1.18), einzelne Plugins nur unter Erweitert
            $all = $installAll !== '' ? $installAll . '<details class="mgd-tools-advanced"><summary>' . Text::e(ToolsTexts::INSTALL_ADVANCED) . '</summary>' . $in . '</details>' : $in;
            $out .= self::section('install', ToolsTexts::INSTALL, $all);
        }

        return self::wrap(ToolsTexts::MENU, $message, $out, ToolsTexts::INTRO, $check);
    }

    /** @param array<string,mixed> $r */
    public static function row(array $r): string
    {
        $icon = (string) ($r['icon'] ?? '');
        // Icon kaputt (z. B. Dateirechte) > MGD-M dahinter bleibt sichtbar (Befund Michael: Share ohne Icon)
        $img = '<span class="mgd-tools-icon">' . self::mark(32)
            . ($icon !== '' ? '<img src="' . Text::e($icon) . '" alt="" width="32" height="32" loading="lazy" onerror="this.remove()">' : '') . '</span>';
        $latest = (string) ($r['latest'] ?? '');
        $state = (string) ($r['state'] ?? 'off');
        $inactive = ($r['inactive'] ?? false) === true;
        [$label, $tone] = match (true) {
            $inactive => [ToolsTexts::INACTIVE, 'grey'],
            $state === 'fail' => [ToolsTexts::ERROR_BADGE, 'red'],
            $latest === '' => [ToolsTexts::UNKNOWN, 'grey'],
            ($r['newer'] ?? false) === true => [ToolsTexts::NEWER, 'orange'],
            default => [ToolsTexts::CURRENT, 'green'],
        };
        $badge = '<span class="mgd-tools-badge mgd-tools-badge--' . $tone . '">' . Text::e($label) . '</span>';
        if (!$inactive && ($r['newer'] ?? false) === true) {
            // ohne automatische Updates gibt es kein WP-Angebot > direkt zum Download
            $manual = (string) ($r['manual'] ?? '');
            $badge = $manual === '' ? '<a href="plugins.php" class="mgd-tools-badge-link">' . $badge . '</a>'
                : '<a href="' . Text::e($manual) . '" class="mgd-tools-badge-link" target="_blank" rel="noopener noreferrer">' . $badge . ' ' . Text::e(ToolsTexts::MANUAL_LINK) . '</a>';
        }
        $notice = (string) ($r['notice'] ?? '');
        if ($notice !== '') {
            $badge .= '<span class="mgd-tools-note">' . Text::e($notice) . '</span>';
        }
        $links = [];
        if (($r['settings'] ?? '') !== '') {
            $links[] = '<a href="' . Text::e((string) $r['settings']) . '">' . Text::e(ToolsTexts::SETTINGS) . '</a>';
        }
        if (($r['details'] ?? '') !== '') {
            $links[] = '<a href="' . Text::e((string) $r['details']) . '" target="_blank" rel="noopener noreferrer">' . Text::e(ToolsTexts::DETAILS) . '</a>';
        }
        if (($r['reset'] ?? '') !== '') {
            $links[] = '<a href="' . Text::e((string) $r['reset']) . '">' . Text::e(OriginalReset::LINK) . '</a>';
        }
        // data-label: auf dem Handy wird jede Zeile eine Karte mit Beschriftung
        $c = ToolsTexts::COLS;
        $td = static fn (int $i, string $html): string => '<td data-label="' . Text::e($c[$i]) . '">' . $html . '</td>';
        $lic = is_array($r['license'] ?? null) ? LicenseBadge::html($r['license']) : '–';
        // Knopf kommt fertig aus PluginToggle::form (escaped)
        $toggle = (string) ($r['toggle'] ?? '');

        return '<tr><th scope="row"><span class="mgd-tools-plugin">' . $img . '<span class="mgd-tools-name">' . Text::e((string) ($r['name'] ?? '')) . '</span></span></th>'
            . $td(1, Text::e((string) ($r['installed'] ?? '')))
            . $td(2, Text::e($latest !== '' ? $latest : '–'))
            . $td(3, $badge)
            . $td(4, $lic)
            // inaktiv = Plugin läuft nicht, prüft also auch nix
            . $td(5, $inactive ? '–' : '<span class="mgd-tools-check-text">' . Text::e(self::check($state, (int) ($r['ok'] ?? 0), (int) ($r['fail'] ?? 0))) . '</span>')
            . $td(6, '<span class="mgd-tools-actions">' . implode(' ', $links) . $toggle . '</span>') . '</tr>';
    }

    /** ein Schalter "Automatische Updates" für alle MGD-Plugins. $on null = gemischt */
    public static function installAll(?bool $on, string $nonceField): string
    {
        return '<form method="post" class="mgd-tools-install-all">' . $nonceField
            . '<input type="hidden" name="mgd_tools_install_all_do" value="1">'
            . '<p><label><input type="checkbox" name="mgd_tools_install_all" value="1"' . ($on === true ? ' checked' : '') . '> ' . Text::e(ToolsTexts::INSTALL_ALL) . '</label></p>'
            . '<p class="description">' . Text::e(ToolsTexts::INSTALL_ALL_HINT) . '</p>'
            . '<p>' . \Mgd\WordPressMcp\Kit\Install\Settings::links() . '</p>'
            . ($on === null ? '<p class="mgd-tools-note">' . Text::e(ToolsTexts::INSTALL_MIXED) . '</p>' : '')
            . '<p><button type="submit" class="button">' . Text::e(ToolsTexts::SAVE) . '</button></p></form>';
    }

    /** MGD-M Kachel, kommt aus dem gemeinsamen Rahmen */
    public static function mark(int $size): string
    {
        return UiFrame::mark($size);
    }

    /** Jetzt prüfen = Hauptknopf oben rechts im Kopf, $action leer = gleiche Seite (Übersicht) */
    public static function checkForm(string $nonceField, string $action = ''): string
    {
        return '<form method="post" class="mgd-tools-check"' . ($action !== '' ? ' action="' . Text::e($action) . '"' : '') . '>' . $nonceField
            . '<button type="submit" class="button mgd-ui-btn mgd-ui-btn--light" name="mgd_tools_do" value="check">' . Text::e(ToolsTexts::CHECK_NOW) . '</button></form>';
    }

    public static function check(string $state, int $ok, int $fail): string
    {
        return match ($state) {
            // alte Plugins speichern nur "1" statt Zeit > ohne Datum
            'ok' => $ok > 1000000000 ? sprintf(ToolsTexts::CHECK_OK, self::date($ok)) : ToolsTexts::CHECK_OK_NODATE,
            'fail' => sprintf(ToolsTexts::CHECK_FAIL, $fail > 0 ? self::date($fail) : '–'),
            'none' => ToolsTexts::CHECK_NONE,
            'paused' => ToolsTexts::CHECK_PAUSED,
            default => ToolsTexts::CHECK_OFF,
        };
    }

    /** @param array<string,string> $labels Berechtigung => Name der Pro-Funktion, $free = fertige Free-Lizenz-Karte */
    public static function license(LicenseClient $l, string $nonceField, string $message, array $labels, string $free = '', string $legal = ''): string
    {
        if (!\current_user_can('manage_options')) {
            return '';
        }
        $legal = $legal !== '' ? self::section('legal', \Mgd\WordPressMcp\Kit\License\LegalTextsTexts::TITLE, $legal) : '';
        // Free-Karte immer, ohne Pro nur der Satz dazu. Theme aktiv = auf dessen Reiter zeigen
        if (!$l->enabled()) {
            $own = Tools::ownProNames();
            $satz = $own === [] ? ToolsTexts::LICENSE_OFF : sprintf(\Mgd\WordPressMcp\Kit\License\FreeLicenseTexts::OWN_PRO, implode(' und ', $own));

            return self::wrap(ToolsTexts::LICENSE, $message, $free . '<section class="mgd-kit-section"><p>' . Text::e($satz) . '</p></section>' . $legal, ToolsTexts::LICENSE_INTRO);
        }
        // Reihenfolge Kit 1.24: Dein Stand, Tabelle je Plugin, Schlüsselfeld (breit), Free-Lizenz eingeklappt
        $parts = function_exists('wp_create_nonce') ? LicenseStatusCard::partsForClient($l, (string) \wp_create_nonce(LicenseStatusCard::AJAX)) : ['state' => '', 'per' => ''];
        $nav = '<nav class="mgd-tools-anchors" aria-label="' . Text::e(ToolsTexts::NAV_LABEL) . '"><a href="#mgd-tools-h-licstate">' . Text::e(ToolsTexts::NAV_STAND) . '</a>'
            . ($parts['per'] !== '' ? '<a href="#mgd-tools-h-licper">' . Text::e(ToolsTexts::NAV_PLUGINS) . '</a>' : '')
            . '<a href="#mgd-tools-h-key">' . Text::e(ToolsTexts::NAV_KEY) . '</a><a href="#mgd-fk-h">' . Text::e(ToolsTexts::NAV_FREE) . '</a>'
            . ($legal !== '' ? '<a href="#mgd-tools-h-legal">' . Text::e(\Mgd\WordPressMcp\Kit\License\LegalTextsTexts::TITLE) . '</a>' : '') . '</nav>';
        $key = '<section class="mgd-kit-section mgd-ui-card mgd-tools-keybox" aria-labelledby="mgd-tools-h-key"><h2 id="mgd-tools-h-key">' . Text::e(ToolsTexts::LIC_KEY_TITLE) . '</h2>' . LicenseView::html($l, Tools::PARENT, $nonceField) . '</section>';

        return self::wrap(ToolsTexts::LICENSE, $message, $nav . $parts['state'] . $parts['per'] . $key . $free . $legal . LicenseStatusCard::script(), ToolsTexts::LICENSE_INTRO);
    }

    // alter Name, Rahmen kommt jetzt aus PageFrame (Kit 1.22), ohne Knopf = Jetzt prüfen aus dem Rahmen
    public static function wrap(string $title, string $message, string $body, string $intro = '', ?string $action = null): string
    {
        return PageFrame::render($title, $body, $intro, $action ?? PageFrame::check(), $message);
    }

    private static function section(string $id, string $title, string $body): string
    {
        $hid = 'mgd-tools-h-' . $id;

        return '<section class="mgd-kit-section mgd-ui-card" aria-labelledby="' . $hid . '"><h2 id="' . $hid . '">' . Text::e($title) . '</h2>' . $body . '</section>';
    }

    private static function date(int $ts): string
    {
        return function_exists('wp_date') ? (string) \wp_date('d.m.Y H:i', $ts) : gmdate('d.m.Y H:i', $ts);
    }

    public static function style(): string
    {
        $css = is_file(Dashboard::CSS) ? (string) file_get_contents(Dashboard::CSS) : '';

        // altes Kit-CSS zuerst, dann MGD-Tokens + Bausteine + Umschalter, zuletzt WP-Anpassungen (Reihenfolge entscheidet)
        return '<style>' . str_replace('</', '', $css) . '</style>' . Look::inline(self::CSS);
    }

    // nur WP-Anpassungen, Farben/Abstände kommen aus den MGD-Tokens (mgd-tokens.css), Doku > docs/DESIGN-KONZEPT.md
    private const CSS = '.mgd-tools{max-width:1180px}.mgd-tools .wp-header-end{margin:0 0 12px;border:0}'
        // WP-Knöpfe in unseren Karten: Größe + Ecken wie die Bausteine
        . '.mgd-tools .button.mgd-ui-btn{line-height:42px;min-height:44px}.mgd-tools-head .button.mgd-ui-btn{min-height:44px;line-height:42px}'
        . '.mgd-tools .mgd-kit-section{padding:var(--mgd-ui-space-2) var(--mgd-ui-space-5) var(--mgd-ui-space-5)}'
        // keine Karte in der Karte, Katalog hat eigene Karten
        . '.mgd-tools .mgd-kit-section:has(.mgd-kit-catalog){background:transparent;border:0;box-shadow:none;padding-left:0;padding-right:0}'
        . '.mgd-tools .mgd-kit-section h2{font-size:var(--mgd-ui-text-lg);margin:var(--mgd-ui-space-4) 0 var(--mgd-ui-space-3)}'
        . '.mgd-tools .mgd-ui-acc{padding:var(--mgd-ui-space-5)}.mgd-tools .mgd-ui-acc h2{margin:0}'
        . '.mgd-tools-table:not(.mgd-tools-licstate) td:last-child{white-space:nowrap}'
        // Dein Stand: Kacheln kommen aus mgd-ui.css (.mgd-ui-facts)
        . '.mgd-tools-licstate{margin-bottom:var(--mgd-ui-space-4)}'
        // Freigeschaltet je Plugin: Pro-Liste + kostenlose als Namen, grün = frei, blau = Pro ansehen
        . '.mgd-tools-per-lead{margin:0 0 var(--mgd-ui-space-4);color:var(--mgd-ui-text-muted)}'
        . '.mgd-tools-per h3{margin:var(--mgd-ui-space-5) 0 var(--mgd-ui-space-2);font-size:var(--mgd-ui-text-sm);font-weight:600;color:var(--mgd-ui-text-muted);text-transform:uppercase;letter-spacing:.05em}'
        . '.mgd-tools-pro,.mgd-tools-free{list-style:none;margin:0;padding:0}'
        . '.mgd-tools-pro li{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:4px 16px;align-items:center;margin:0;padding:var(--mgd-ui-space-4) 0;border-top:1px solid var(--mgd-ui-border)}.mgd-tools-pro li:first-child{border-top:0}'
        . '.mgd-tools-pro-name{font-weight:600;font-size:var(--mgd-ui-text-md);color:var(--mgd-ui-heading)}.mgd-tools-pro-what{grid-column:1;color:var(--mgd-ui-text-muted);font-size:var(--mgd-ui-text-sm)}'
        . '.mgd-tools-pro-side{grid-column:2;grid-row:1/span 2;text-align:right}.mgd-tools-pro-state,.mgd-tools-pro-hint{display:block}.mgd-tools-pro-hint{font-size:var(--mgd-ui-text-sm);color:var(--mgd-ui-text-muted)}'
        . '.mgd-tools-pro-state{font-weight:600;color:var(--mgd-ui-text-muted)}.mgd-tools-pro-state--on,.mgd-tools-pro-state--on+.mgd-tools-pro-hint{color:var(--mgd-ui-success)}.mgd-tools-pro-state--on::before{content:"\\2713";margin-right:6px;font-weight:700}'
        . '.mgd-ui a.mgd-tools-pro-link{display:inline-block;margin-top:4px;color:var(--mgd-ui-info);font-weight:600;text-decoration:none}.mgd-ui a.mgd-tools-pro-link:hover,.mgd-ui a.mgd-tools-pro-link:focus-visible{text-decoration:underline}'
            // Verbinden-Fenster (1.27) Erfolg gruen, Fehler rot, hell+dunkel ueber Tokens
            . '.mgd-ui .mgd-acc-modal{width:min(420px,calc(100vw - 32px));padding:28px 28px 24px;border:1px solid var(--mgd-ui-border);border-radius:14px;background:var(--mgd-ui-bg);color:var(--mgd-ui-text);box-shadow:0 18px 50px rgba(0,0,0,.35)}'
            . '.mgd-ui .mgd-acc-modal::backdrop{background:rgba(17,18,20,.6)}'
            . '.mgd-ui .mgd-acc-modal h2{margin:0 0 6px;font-size:20px;line-height:1.3;color:var(--mgd-ui-heading)}'
            . '.mgd-ui .mgd-acc-modal p{margin:0 0 20px;color:var(--mgd-ui-text-muted)}'
            . '.mgd-ui .mgd-acc-modal__mark{width:44px;height:44px;margin-bottom:14px;border-radius:50%;display:grid;place-items:center;border:2px solid var(--mgd-ui-success);color:var(--mgd-ui-success)}'
            . '.mgd-ui .mgd-acc-modal--fail .mgd-acc-modal__mark{border-color:var(--mgd-ui-accent);color:var(--mgd-ui-accent)}'
            . '.mgd-ui .mgd-acc-modal__actions{display:flex;flex-wrap:wrap;gap:10px;margin:0}.mgd-ui .mgd-acc-modal__actions form{margin:0}'
            . '.mgd-ui .mgd-acc-modal__x-form{position:absolute;top:12px;right:12px;margin:0}'
            . '.mgd-ui .mgd-acc-modal__x{width:36px;height:36px;display:grid;place-items:center;padding:0;border:0;border-radius:8px;background:transparent;color:var(--mgd-ui-text-muted);cursor:pointer}'
            . '.mgd-ui .mgd-acc-modal__x:hover{background:var(--mgd-ui-surface);color:var(--mgd-ui-heading)}.mgd-ui .mgd-acc-modal__x:focus-visible{outline:2px solid var(--mgd-ui-heading);outline-offset:2px}'
            // Knoepfe im Fenster: WP-Kern faerbt sie beim Fokus blau, hier fest
            . '.mgd-ui .mgd-acc-modal .mgd-ui-btn--primary,.mgd-ui .mgd-acc-modal .mgd-ui-btn--primary:hover,.mgd-ui .mgd-acc-modal .mgd-ui-btn--primary:focus{background:var(--mgd-ui-accent);border-color:var(--mgd-ui-accent);color:var(--mgd-ui-on-accent)}'
            . '.mgd-ui .mgd-acc-modal .mgd-ui-btn--primary:hover{background:var(--mgd-ui-accent-hover);border-color:var(--mgd-ui-accent-hover)}'
            . '.mgd-ui .mgd-acc-modal .mgd-ui-btn:not(.mgd-ui-btn--primary),.mgd-ui .mgd-acc-modal .mgd-ui-btn:not(.mgd-ui-btn--primary):focus{background:transparent;border-color:var(--mgd-ui-border-strong);color:var(--mgd-ui-heading)}'
            . '.mgd-ui .mgd-acc-modal .mgd-ui-btn:focus-visible{outline:2px solid var(--mgd-ui-heading);outline-offset:2px;box-shadow:none}'
            // Pro ansehen blau, die Linkregeln vom Rahmen färben sonst rot (1.26.10)
            . '.mgd-tools .mgd-kit-section a.mgd-tools-pro-link,.mgd-tools .mgd-kit-section a.mgd-tools-pro-link:hover{color:var(--mgd-ui-info)!important}'
        . '.mgd-tools-free{display:flex;flex-wrap:wrap;gap:6px}.mgd-tools-free li{margin:0;padding:3px 10px;border:1px solid var(--mgd-ui-border);border-radius:999px;background:var(--mgd-ui-surface-2);font-size:var(--mgd-ui-text-sm)}'
        // Handy: Status unter den Namen
        . '@media (max-width:600px){.mgd-tools-pro li{grid-template-columns:1fr}.mgd-tools-pro-side{grid-column:1;grid-row:auto;text-align:left}}'
        // Sprungleiste oben, Abschnitte rutschen nicht unter die Admin-Leiste
        . '.mgd-tools-anchors{display:flex;flex-wrap:wrap;gap:var(--mgd-ui-space-2) var(--mgd-ui-space-5);margin:0 0 var(--mgd-ui-space-5);padding:0 var(--mgd-ui-space-2)}'
        . '.mgd-tools-anchors a{display:inline-flex;align-items:center;min-height:44px;font-weight:600;text-decoration:none}.mgd-tools-anchors a:hover{text-decoration:underline}'
        . '.mgd-tools h2[id]{scroll-margin-top:48px}'
        . '.mgd-tools-next{margin:var(--mgd-ui-space-4) 0 0;padding:var(--mgd-ui-space-3) var(--mgd-ui-space-4);border-radius:var(--mgd-ui-radius-md);background:var(--mgd-ui-info-bg);border:1px solid var(--mgd-ui-info-border);color:var(--mgd-ui-text);max-width:70ch}'
        . '.mgd-tools-stand-actions{display:flex;flex-wrap:wrap;align-items:center;gap:var(--mgd-ui-space-3) var(--mgd-ui-space-5);margin-top:var(--mgd-ui-space-4)}.mgd-tools-keycopy,.mgd-tools-buy{margin:0}'
        // Schlüsselfeld breit
        . '.mgd-tools .mgd-kit-license input[type=password],.mgd-tools .mgd-kit-license input[type=text]{width:100%;max-width:none}'
        . '.mgd-tools-plugin{display:flex;align-items:center;gap:12px;white-space:nowrap;font-weight:600;color:var(--mgd-ui-heading)}'
        . '.mgd-tools-icon{position:relative;flex:0 0 36px;width:36px;height:36px}'
        . '.mgd-tools-icon img,.mgd-tools-icon svg{position:absolute;inset:0;width:36px;height:36px;border-radius:9px}'
        // Schilder in der Tabelle = Status-Schild ohne Punkt
        . '.mgd-tools-badge{display:inline-block;padding:2px 10px;border-radius:999px;font-size:12px;font-weight:600;line-height:20px;white-space:nowrap}'
        . '.mgd-tools-badge--green{background:var(--mgd-ui-success-bg);color:var(--mgd-ui-success)}.mgd-tools-badge--orange{background:var(--mgd-ui-warning-bg);color:var(--mgd-ui-warning)}'
        . '.mgd-tools-badge--grey{background:var(--mgd-ui-surface-2);color:var(--mgd-ui-text-muted)}.mgd-tools-badge--red{background:var(--mgd-ui-danger-bg);color:var(--mgd-ui-danger)}'
        . '.mgd-tools-badge-link{text-decoration:none}.mgd-tools-note{display:block;margin-top:4px;color:var(--mgd-ui-text-muted);font-size:12px}'
        . '.mgd-tools-check-text{color:var(--mgd-ui-text-muted);font-size:13px}.mgd-tools-inline{display:inline}.mgd-tools-unlocks{margin:4px 0 0 18px;list-style:disc}'
        . '.mgd-tools-lic{display:inline-flex;flex-wrap:wrap;align-items:center;gap:6px}.mgd-tools-lic-checked{margin:12px 0 0;color:var(--mgd-ui-text-muted);font-size:12px}'
        . '.mgd-tools-actions{display:inline-flex;flex-wrap:wrap;align-items:center;gap:8px 16px}.mgd-tools-toggle{display:inline;margin:0}'
        . '.mgd-tools-advanced summary{cursor:pointer;color:var(--mgd-ui-text-muted);margin-top:8px}'
        . '.mgd-tools .description,.mgd-tools label{color:var(--mgd-ui-text)}'
        // WP-Knöpfe unter Maus/Fokus nicht WP-Blau (im Dunkeln 2:1, Befund H2)
        . '.mgd-tools .button:not(.button-primary):not(.mgd-ui-btn--primary):not(.mgd-ui-btn--light):not(.mgd-kit-catalog__button):hover,.mgd-tools .button:not(.button-primary):not(.mgd-ui-btn--primary):not(.mgd-ui-btn--light):not(.mgd-kit-catalog__button):focus{color:var(--mgd-ui-heading)!important;border-color:var(--mgd-ui-heading)!important;background:var(--mgd-ui-surface)!important}'
        // Farb-Vorschau zeigt den hellen WP-Admin > immer weisses Musterfeld, auch im Dunkeln (Befund D7)
        . '.mgd-tools .mgd-tools-preview{display:inline-flex;flex-wrap:wrap;align-items:center;gap:8px;margin:0;padding:10px 14px;border-radius:10px;background:#fff;color:#1d2327;border:1px solid var(--mgd-ui-border)}'
        // Vorschau Menüpunkt wie WP-Admin Menü
        . '.mgd-tools .mgd-tools-preview__menu{display:inline-block;padding:6px 12px;border-radius:6px;font-size:14px;font-weight:600;line-height:1.4}'
        // Links in Karten fest (Divi-Admin färbte sie weiß), fremde WP-Hinweise immer lesbar
        . '.mgd-tools .mgd-kit-section a:not(.button):not(.mgd-ui-btn):not(.mgd-tools-pro-link){color:var(--mgd-tools-link, var(--mgd-ui-accent-text))!important}'
        // WP-Textknöpfe (button-link) nicht WP-Blau, auch im Dunkeln lesbar (Abnahme 1.22.1)
        . '.mgd-tools .button-link,.mgd-tools .button-link:hover,.mgd-tools .button-link:focus{color:var(--mgd-tools-link, var(--mgd-ui-accent-text))!important}'
        // Auswahl + Zahlenfelder mind. 44px hoch
        . '.mgd-tools select,.mgd-tools input[type=number]{min-height:44px}'
        . '.mgd-tools .notice{position:relative;background:var(--mgd-ui-info-bg)!important;border:1px solid var(--mgd-ui-info-border)!important;border-radius:10px}.mgd-tools .notice,.mgd-tools .notice p,.mgd-tools .notice strong{color:var(--mgd-ui-text)!important}.mgd-tools .notice a{color:var(--mgd-ui-info)!important;text-decoration:underline}'
        . '.mgd-tools .mgd-kit-message{margin:0 0 var(--mgd-ui-space-4);padding:var(--mgd-ui-space-3) var(--mgd-ui-space-4);border-radius:var(--mgd-ui-radius-md);background:var(--mgd-ui-info-bg);border:1px solid var(--mgd-ui-info-border);color:var(--mgd-ui-text)}.mgd-tools .mgd-kit-message p{margin:0;color:var(--mgd-ui-text)}'
        . '.mgd-tools .mgd-kit-message--ok{background:var(--mgd-ui-success-bg);border-color:var(--mgd-ui-success-border)}.mgd-tools .mgd-kit-message--error{background:var(--mgd-ui-danger-bg);border-color:var(--mgd-ui-danger-border);border-width:2px}'
        // Hinweistafeln klar farbig: Info blau (Standard), Warnung gelb, Erfolg grün, Fehler rot
        . '.mgd-tools .notice-warning{background:var(--mgd-ui-warning-bg)!important;border-color:var(--mgd-ui-warning-border)!important}.mgd-tools .notice-success{background:var(--mgd-ui-success-bg)!important;border-color:var(--mgd-ui-success-border)!important}.mgd-tools .notice-error{background:var(--mgd-ui-danger-bg)!important;border-color:var(--mgd-ui-danger-border)!important}'
        // Warnung im Dunkeln klar gelb: 2px gelber Rand + gelbes Label, Fläche bleibt neutral (kein Braun, keine Streifen)
        . '.mgd-tools .notice-warning{border-width:2px!important}.mgd-tools .notice-warning strong{color:var(--mgd-ui-warning)!important}'
        // Fokus im Hinweis sichtbar (WP setzt outline transparent) + abgeschaltete WP-Knöpfe lesbar
        . '.mgd-tools .notice a:focus,.mgd-tools .notice a:focus-visible{outline:2px solid var(--mgd-ui-focus)!important;outline-offset:2px;box-shadow:0 0 0 4px var(--mgd-ui-focus-ring)!important}'
        . '.mgd-tools .button:disabled,.mgd-tools .button[disabled],.mgd-tools .button-primary:disabled,.mgd-tools .button-primary[disabled]{color:var(--mgd-ui-text-muted)!important;background:var(--mgd-ui-surface-2)!important;border-color:var(--mgd-ui-border-strong)!important;opacity:1}'
        // WP-Schließen-× wie im Original (altes Kit-CSS machte daraus einen großen Knopf)
        . '.mgd-tools .notice .notice-dismiss{position:absolute;top:0;right:1px;margin:0;padding:9px;min-height:0;min-width:0;width:auto;height:auto;border:0;background:none;box-shadow:none;color:var(--mgd-ui-text-muted)}.mgd-tools .notice .notice-dismiss::before{color:var(--mgd-ui-text-muted)}'
        . '@media (max-width:782px){.mgd-tools-head__action .mgd-tools-check,.mgd-tools-head__action .mgd-tools-check .button{width:100%}.mgd-tools-table:not(.mgd-tools-licstate) td:last-child,.mgd-tools-plugin{white-space:normal}.mgd-tools-actions{display:flex;flex-wrap:wrap;max-width:100%}.mgd-tools .mgd-ui-mode{flex-wrap:wrap}}';
}
