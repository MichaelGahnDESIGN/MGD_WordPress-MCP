<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Platform\WordPress;

use Mgd\WordPressMcp\Kit\License\LicenseClient;
use Mgd\WordPressMcp\Kit\Support\Text;

// Lizenz-Status-Karte in MGD Tools > Lizenz (Kit 1.18): welche Lizenz läuft, bis wann, was je Plugin frei ist
// nur aus vorhandenen Daten (keine Konto-Knöpfe, die kommen mit 1.19). Schlüssel-Kopieren holt per Ajax, nie im HTML
final class LicenseStatusCard
{
    public const AJAX = 'mgd_tools_license_key';
    // Paket-Namen wie auf theme.michael-gahn.de (Plugin-Pro-Pakete)
    public const PACKAGES = \Mgd\WordPressMcp\Kit\License\LicenseCardTexts::PACKAGES;

    /**
     * reines HTML, testbar
     * @param array{valid:bool,tier:string,reason:string,source:string,entitlements:list<string>} $state
     * @param list<array{name:string,pro:array<string,string>,ownPro?:bool}> $plugins aktive MGD-Plugins mit Pro-Berechtigungen
     */
    public static function html(array $state, string $sku, int $end, string $domain, int $checked, array $plugins, bool $hasToken, string $nonce): string
    {
        $p = self::parts($state, $sku, $end, $domain, $checked, $plugins, $hasToken, $nonce);

        return $p['state'] . $p['per'] . self::script();
    }

    /**
     * Kasten "Dein Stand" und Tabelle je Plugin getrennt, damit die Seite dazwischen das Schlüsselfeld setzen kann
     * @param array{valid:bool,tier:string,reason:string,source:string,entitlements:list<string>} $state
     * @param list<array{name:string,pro:array<string,string>,ownPro?:bool}> $plugins
     * @return array{state:string,per:string}
     */
    public static function parts(array $state, string $sku, int $end, string $domain, int $checked, array $plugins, bool $hasToken, string $nonce): array
    {
        $allPro = [];
        foreach ($plugins as $p) {
            $allPro += $p['pro'];
        }
        // Datum steht in eigener Zeile, Schild nur Gültig / Abgelaufen
        $b = LicenseBadge::of(array_keys($allPro), $state, 0);
        $art = $state['valid'] && $state['entitlements'] !== [] ? ToolsTexts::LIC_PRO : ToolsTexts::LIC_FREE;
        $pkg = \Mgd\WordPressMcp\Kit\License\LicenseCardTexts::packageName($sku, $allPro);
        $f = static fn (string $k, string $v): string => '<div><dt>' . Text::e($k) . '</dt><dd>' . $v . '</dd></div>';
        // grosse Kacheln: Status, Paket, Gültig bis, Domain. Klein darunter: Art, Zuletzt geprüft
        $big = $f(ToolsTexts::LIC_STATUS, '<span class="mgd-tools-badge mgd-tools-badge--' . Text::e($b['tone']) . '">' . Text::e($hasToken ? $b['status'] : ToolsTexts::LIC_NONE) . '</span>')
            . $f(ToolsTexts::LIC_PACKAGE, Text::e($pkg))
            . $f(ToolsTexts::LIC_UNTIL, Text::e($end > 0 && $state['valid'] ? self::date($end) : '–'))
            . $f(ToolsTexts::LIC_DOMAIN, Text::e($domain !== '' ? $domain : '–'));
        $small = $f(ToolsTexts::LIC_ART, Text::e($art)) . $f(ToolsTexts::LIC_LAST_CHECK, Text::e($checked > 0 ? self::date($checked, true) : '–'));
        $rows = '<dl class="mgd-ui-facts mgd-tools-licstate">' . $big . '</dl><dl class="mgd-ui-facts mgd-ui-facts--small">' . $small . '</dl>';
        $next = \Mgd\WordPressMcp\Kit\License\LicenseCardTexts::nextStep($state, $hasToken);
        // Pro-Plugins als Liste mit Status in Worten, kostenlose nur als Namen drunter
        $per = '';
        $free = [];
        foreach ($plugins as $p) {
            $own = ($p['ownPro'] ?? false) === true;
            $name = Tools::shortName($p['name']);
            if ($p['pro'] === [] && !$own) {
                $free[] = '<li>' . Text::e($name) . '</li>';
                continue;
            }
            $pb = LicenseBadge::of(array_keys($p['pro']), $state, $end, $own);
            $what = $p['pro'] !== [] ? implode(', ', array_values($p['pro'])) : \Mgd\WordPressMcp\Kit\License\LicenseCardTexts::OWN_WHAT;
            $on = $p['pro'] !== [] && in_array($pb['tone'], ['green', 'orange'], true);
            [$cls, $word] = match (true) {
                $on => ['on', ToolsTexts::LIC_ON],
                $p['pro'] === [] => ['own', ToolsTexts::LIC_OWN],
                default => ['off', ToolsTexts::LIC_OFF],
            };
            // Aktion nur wenn nicht frei, Ziel = Kaufseite
            $act = $cls === 'off' ? '<a class="mgd-tools-pro-link" href="' . Text::e(\Mgd\WordPressMcp\Kit\Account\Account::BASE . '/app/kaufen') . '" target="_blank" rel="noopener noreferrer">' . Text::e(ToolsTexts::LIC_SEE_PRO) . '</a>' : '';
            $per .= '<li><span class="mgd-tools-pro-name">' . Text::e($name) . '</span><span class="mgd-tools-pro-what">' . Text::e($what) . '</span>'
                . '<span class="mgd-tools-pro-side"><span class="mgd-tools-pro-state mgd-tools-pro-state--' . $cls . '">' . Text::e($word) . '</span>'
                . '<span class="mgd-tools-pro-hint">' . Text::e($pb['status']) . '</span>' . $act . '</span></li>';
        }
        $copy = $hasToken ? '<p class="mgd-tools-keycopy"><button type="button" class="button" data-mgd-keycopy data-nonce="' . Text::e($nonce) . '">' . Text::e(ToolsTexts::KEY_COPY) . '</button>'
            . ' <span class="mgd-tools-note" role="status" aria-live="polite" data-mgd-keycopy-msg></span></p>' : '';

        // Pro buchen nur ohne aktives Pro, sonst Konto verwalten (Link zur Plattform)
        $hasPro = $state['valid'] && $state['entitlements'] !== [];
        $buy = $allPro !== [] && !$hasPro
            ? '<p class="mgd-tools-buy"><a class="button mgd-ui-btn mgd-ui-btn--primary" href="' . Text::e(\Mgd\WordPressMcp\Kit\Account\Account::BASE . '/app/kaufen') . '" target="_blank" rel="noopener noreferrer">'
                . Text::e(\Mgd\WordPressMcp\Kit\License\LicenseCardTexts::BUY) . '</a> <span class="mgd-tools-note">' . Text::e(\Mgd\WordPressMcp\Kit\License\LicenseCardTexts::BUY_HINT) . '</span></p>'
            : ($hasPro ? '<p class="mgd-tools-buy"><a class="button mgd-ui-btn" href="' . Text::e(\Mgd\WordPressMcp\Kit\Account\Account::BASE . '/app') . '" target="_blank" rel="noopener noreferrer">'
                . Text::e(\Mgd\WordPressMcp\Kit\License\LicenseCardTexts::MANAGE) . '</a> <span class="mgd-tools-note">' . Text::e(\Mgd\WordPressMcp\Kit\License\LicenseCardTexts::BUY_HINT) . '</span></p>' : '');
        // Nächster Schritt als eigener Satz unter der Tabelle, nicht als Tabellenzeile
        $nextHtml = $next !== '' ? '<p class="mgd-tools-next"><strong>' . Text::e(\Mgd\WordPressMcp\Kit\License\LicenseCardTexts::NEXT) . ':</strong> ' . Text::e($next) . '</p>' : '';

        return [
            'state' => '<section class="mgd-kit-section mgd-ui-card mgd-tools-stand" aria-labelledby="mgd-tools-h-licstate"><h2 id="mgd-tools-h-licstate">' . Text::e(ToolsTexts::LIC_CARD) . '</h2>'
                . $rows . $nextHtml . ($copy . $buy !== '' ? '<div class="mgd-tools-stand-actions">' . $copy . $buy . '</div>' : '') . '</section>',
            'per' => $per . implode('', $free) !== '' ? '<section class="mgd-kit-section mgd-ui-card mgd-tools-per" aria-labelledby="mgd-tools-h-licper"><h2 id="mgd-tools-h-licper">' . Text::e(ToolsTexts::LIC_PER_PLUGIN) . '</h2>'
                . '<p class="mgd-tools-per-lead">' . Text::e(ToolsTexts::LIC_PER_LEAD) . '</p>'
                . ($per !== '' ? '<h3>' . Text::e(ToolsTexts::LIC_WITH_PRO) . '</h3><ul class="mgd-tools-pro">' . $per . '</ul>' : '')
                . ($free !== [] ? '<h3>' . Text::e(ToolsTexts::LIC_FREE_ONLY) . '</h3><ul class="mgd-tools-free">' . implode('', $free) . '</ul><p class="mgd-tools-note">' . Text::e(ToolsTexts::LIC_FREE_NOTE) . '</p>' : '')
                . '</section>' : '',
        ];
    }

    /** @return array{state:string,per:string} */
    public static function partsForClient(LicenseClient $l, string $nonce): array
    {
        $plugins = [];
        foreach (Tools::entries() as $e) {
            $plugins[] = ['name' => (string) $e['name'], 'pro' => (array) $e['pro'], 'ownPro' => ($e['ownPro'] ?? false) === true];
        }

        $parts = self::parts($l->state(), $l->packageSku(), $l->periodEnd(), $l->domain(), $l->checkedAt(), $plugins, $l->hasToken(), $nonce);
        $parts['state'] = self::withWatermark($parts['state'], self::watermarkHint());

        return $parts;
    }

    // Satz "Paket gehört zu Lizenz …1234" vor das Ende vom Kasten (nur Anzeige, nichts wird gesendet)
    public static function withWatermark(string $html, string $hint): string
    {
        if ($hint === '' || !str_ends_with($html, '</section>')) {
            return $html;
        }

        return substr($html, 0, -10) . '<p class="mgd-tools-note mgd-tools-package">' . Text::e(sprintf(ToolsTexts::LIC_WATERMARK, $hint)) . '</p></section>';
    }

    /** erstes Wasserzeichen aus den Ordnern der angemeldeten Plugins, '' = keins */
    public static function watermarkHint(): string
    {
        try {
            $root = defined('WP_PLUGIN_DIR') ? (string) constant('WP_PLUGIN_DIR') : '';
            foreach (Tools::entries() as $e) {
                $dir = dirname((string) ($e['basename'] ?? ''));
                if ($root === '' || $dir === '.' || $dir === '') {
                    continue;
                }
                $w = \Mgd\WordPressMcp\Kit\License\Watermark::read($root . '/' . $dir);
                if ($w !== null) {
                    return $w['hint'];
                }
            }
        } catch (\Throwable) {
        }

        return '';
    }

    public static function forClient(LicenseClient $l, string $nonce): string
    {
        $plugins = [];
        foreach (Tools::entries() as $e) {
            $plugins[] = ['name' => (string) $e['name'], 'pro' => (array) $e['pro'], 'ownPro' => ($e['ownPro'] ?? false) === true];
        }

        return self::html($l->state(), $l->packageSku(), $l->periodEnd(), $l->domain(), $l->checkedAt(), $plugins, $l->hasToken(), $nonce);
    }

    // Ajax: voller Schlüssel nur für Admins mit Nonce, Antwort nicht cachen
    public static function ajax(LicenseClient $l): void
    {
        \check_ajax_referer(self::AJAX);
        if (!\current_user_can('manage_options')) {
            \wp_send_json_error(null, 403);
        }
        \nocache_headers();
        $t = $l->tokenForCopy();
        $t === '' ? \wp_send_json_error(null, 404) : \wp_send_json_success(['key' => $t]);
    }

    // Kopieren im Klick: ClipboardItem mit Promise (Safari), sonst Feld markiert + Hinweis. Schlüssel nicht im DOM lassen
    public static function script(): string
    {
        return '<script>(function(){var b=document.querySelector("[data-mgd-keycopy]");if(!b||b.dataset.ready)return;b.dataset.ready="1";var m=document.querySelector("[data-mgd-keycopy-msg]");'
            . 'var get=function(){var f=new FormData();f.append("action","' . self::AJAX . '");f.append("_wpnonce",b.dataset.nonce);return fetch(window.ajaxurl||"admin-ajax.php",{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(!j||!j.success)throw 0;return j.data.key})};'
            . 'var ok=function(){m.textContent=' . json_encode(ToolsTexts::KEY_COPIED) . '};'
            . 'var manual=function(k){var i=document.createElement("input");i.type="text";i.readOnly=true;i.className="regular-text";i.value=k;b.parentNode.appendChild(i);i.focus();i.select();m.textContent=' . json_encode(ToolsTexts::KEY_COPY_FAIL) . ';setTimeout(function(){i.value="";i.remove()},30000)};'
            . 'b.addEventListener("click",function(){m.textContent="";var p=get();'
            . 'if(window.isSecureContext&&window.ClipboardItem&&navigator.clipboard&&navigator.clipboard.write){navigator.clipboard.write([new ClipboardItem({"text/plain":p.then(function(k){return new Blob([k],{type:"text/plain"})})})]).then(ok,function(){p.then(manual,function(){m.textContent=' . json_encode(ToolsTexts::RETRY) . '})});return;}'
            . 'p.then(function(k){var t=document.createElement("textarea");t.value=k;t.style.position="fixed";t.style.opacity="0";document.body.appendChild(t);t.select();var d=false;try{d=document.execCommand("copy")}catch(e){}t.value="";t.remove();d?ok():manual(k)},function(){m.textContent=' . json_encode(ToolsTexts::RETRY) . '})});})();</script>';
    }

    private static function date(int $ts, bool $time = false): string
    {
        $f = $time ? 'd.m.Y H:i' : 'd.m.Y';

        return function_exists('wp_date') ? (string) \wp_date($f, $ts) : gmdate($f, $ts);
    }
}
