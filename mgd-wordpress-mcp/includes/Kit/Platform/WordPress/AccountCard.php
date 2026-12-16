<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Platform\WordPress;

use Mgd\WordPressMcp\Kit\Support\Text;

// Konto-Karte in MGD Tools > Übersicht (Kit 1.19), reines HTML, testbar
final class AccountCard
{
    // Farbe vom Status-Schild je Zustand (Tokens aus mgd-ui.css)
    public const TONE = ['connected' => 'ok', 'open' => 'accent', 'off' => 'warn', 'wait' => '', 'none' => ''];

    /**
     * @param array{state:string,name:?string} $st
     * @param array{ajax?:string,nonce?:string,flash?:string} $ux Verbinden-Fenster (Kit 1.27), leer = altes Neuladen
     */
    public static function html(array $st, string $nonceField, string $postUrl, array $ux = []): string
    {
        $state = in_array($st['state'], ['connected', 'open', 'off', 'wait'], true) ? $st['state'] : 'none';
        $form = static fn (string $do, string $label, bool $primary, bool $newTab): string => '<form method="post" action="' . Text::e($postUrl) . '"' . ($newTab ? ' target="_blank" rel="noopener" data-mgd-acc-connect' : '') . ' class="mgd-tools-inline">'
            . $nonceField . '<input type="hidden" name="action" value="' . AccountLink::ACTION . '"><input type="hidden" name="do" value="' . $do . '">'
            . '<button type="submit" class="button' . ($primary ? ' mgd-ui-btn mgd-ui-btn--primary' : ' mgd-ui-btn') . '">' . Text::e($label) . '</button></form>';
        $link = static fn (string $path, string $label, bool $primary = false): string => '<a class="button ' . ($primary ? 'mgd-ui-btn mgd-ui-btn--primary' : 'mgd-ui-btn') . '" href="' . Text::e(AccountLink::BASE . $path) . '" target="_blank" rel="noopener">' . Text::e($label) . ' <span class="screen-reader-text">(neuer Tab)</span></a>';
        [$pill, $body] = match ($state) {
            'connected' => [ToolsTexts::ACC_PILL_CONNECTED, '<p class="mgd-ui-acc__lead">' . Text::e(ToolsTexts::ACC_CONNECTED) . ' <strong>' . Text::e((string) ($st['name'] ?? '')) . '</strong></p>'
                . '<p class="mgd-ui-acc__sub">' . Text::e(ToolsTexts::ACC_LEAD_CONNECTED) . '</p>'
                . '<div class="mgd-ui-actions">' . $link('/app/updates', ToolsTexts::ACC_OPEN, true) . $form('disconnect', ToolsTexts::ACC_DISCONNECT, false, false) . '</div>'],
            'open' => [ToolsTexts::ACC_PILL_OPEN, '<p class="mgd-ui-acc__lead">' . Text::e(ToolsTexts::ACC_OPEN_TEXT) . '</p>'
                . '<div class="mgd-ui-actions">' . $form('connect', ToolsTexts::ACC_CONNECT, true, true) . $link('/registrieren', ToolsTexts::ACC_REGISTER) . '</div>'
                . '<p class="mgd-ui-hint">' . Text::e(ToolsTexts::ACC_HINT) . '</p>'
                . '<p class="mgd-ui-wait" role="status" hidden>' . Text::e(ToolsTexts::ACC_WAIT) . '</p>'],
            'off' => [ToolsTexts::ACC_PILL_OFF, '<p class="mgd-ui-acc__lead">' . Text::e(ToolsTexts::ACC_OFFLINE) . '</p>'],
            'wait' => [ToolsTexts::ACC_PILL_WAIT, '<p class="mgd-ui-acc__lead">' . Text::e(ToolsTexts::ACC_NEED_KEY) . '</p>'],
            default => [ToolsTexts::ACC_PILL_NONE, '<p class="mgd-ui-acc__lead">' . Text::e(ToolsTexts::ACC_NEED_REPORT) . '</p>'],
        };

        return '<section class="mgd-kit-section mgd-ui-card mgd-ui-acc mgd-ui-acc--' . $state . '" aria-labelledby="mgd-tools-h-account">'
            . '<div class="mgd-ui-acc__icon" aria-hidden="true">' . \Mgd\WordPressMcp\Kit\Ui\Look::linkIcon() . '</div><div class="mgd-ui-acc__body">'
            . '<div class="mgd-ui-acc__top"><h2 id="mgd-tools-h-account">' . Text::e(ToolsTexts::ACC_TITLE) . '</h2><span class="mgd-ui-pill' . (self::TONE[$state] !== '' ? ' mgd-ui-pill--' . self::TONE[$state] : '') . '">' . Text::e($pill) . '</span></div>'
            . $body . '</div></section>' . self::after($state, $st, $ux);
    }

    // Fenster + Script je Zustand
    private static function after(string $state, array $st, array $ux): string
    {
        $ajax = (string) ($ux['ajax'] ?? '');
        if ($state === 'connected' && ($ux['flash'] ?? '') === 'ok') {
            return self::okDialog(is_string($st['name'] ?? null) ? $st['name'] : '');
        }
        if ($state !== 'open') {
            return '';
        }

        return $ajax === '' ? self::script() : self::failDialog() . self::poll($ajax, (string) ($ux['nonce'] ?? ''));
    }

    // Kreuz oben rechts, schliesst per form method=dialog (Esc geht eh)
    private static function closeX(): string
    {
        return '<form method="dialog" class="mgd-acc-modal__x-form"><button type="submit" class="mgd-acc-modal__x" aria-label="' . Text::e(ToolsTexts::ACC_CLOSE) . '">'
            . '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></button></form>';
    }

    // Erfolg, gruener Haken (Wunsch Michael), geht nach dem Laden 1x auf
    public static function okDialog(string $name): string
    {
        $text = $name !== '' ? sprintf(Text::e(ToolsTexts::ACC_OK_TEXT_NAME), '<strong>' . Text::e($name) . '</strong>') : Text::e(ToolsTexts::ACC_OK_TEXT);

        return '<dialog class="mgd-acc-modal mgd-acc-modal--ok" id="mgd-acc-ok" aria-labelledby="mgd-acc-ok-t">' . self::closeX()
            . '<div class="mgd-acc-modal__mark" aria-hidden="true"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></div>'
            . '<h2 id="mgd-acc-ok-t">' . Text::e(ToolsTexts::ACC_OK_TITLE) . '</h2><p>' . $text . '</p>'
            . '<form method="dialog" class="mgd-acc-modal__actions"><button type="submit" class="button mgd-ui-btn mgd-ui-btn--primary" autofocus>' . Text::e(ToolsTexts::ACC_OK_BTN) . '</button></form></dialog>'
            . '<script>(function(){var d=document.getElementById("mgd-acc-ok");if(!d||!d.showModal)return;d.showModal();'
            // ?mgd_acc=ok weg, sonst kommt das Fenster beim Neuladen nochmal
            . 'try{var u=new URL(location.href);u.searchParams.delete("mgd_acc");history.replaceState(null,"",u.toString());}catch(e){}})();</script>';
    }

    // Fehler/Abbruch: Upsi + nochmal verbinden
    public static function failDialog(): string
    {
        return '<dialog class="mgd-acc-modal mgd-acc-modal--fail" id="mgd-acc-fail" role="alertdialog" aria-labelledby="mgd-acc-fail-t" aria-describedby="mgd-acc-fail-p">' . self::closeX()
            . '<div class="mgd-acc-modal__mark" aria-hidden="true"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" focusable="false"><path d="M12 7v6M12 17h.01"/></svg></div>'
            . '<h2 id="mgd-acc-fail-t">' . Text::e(ToolsTexts::ACC_FAIL_TITLE) . '</h2><p id="mgd-acc-fail-p">' . Text::e(ToolsTexts::ACC_FAIL_TEXT) . '</p>'
            . '<div class="mgd-acc-modal__actions"><button type="button" class="button mgd-ui-btn mgd-ui-btn--primary" data-mgd-acc-retry>' . Text::e(ToolsTexts::ACC_RETRY) . '</button>'
            . '<form method="dialog"><button type="submit" class="button mgd-ui-btn">' . Text::e(ToolsTexts::ACC_CLOSE) . '</button></form></div></dialog>';
    }

    /*
     * Bestätigen läuft im neuen Tab, hier alle 4 s Stand abfragen
     * verbunden > neu laden mit ?mgd_acc=ok, Tab zu ohne Verbindung > Upsi (kein Flackern beim zu frühen Zurückwechseln)
     */
    private static function poll(string $ajax, string $nonce): string
    {
        $cfg = (string) json_encode(['a' => $ajax, 'n' => $nonce, 'act' => AccountLink::STATE_AJAX], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        return '<script>(function(){var c=' . $cfg . ',f=document.querySelector("form[data-mgd-acc-connect]"),d=document.getElementById("mgd-acc-fail");if(!f||!d)return;'
            . 'var w=null,t=null,start=0,last=false;'
            . 'function ask(cb){var b=new URLSearchParams();b.set("action",c.act);b.set("n",c.n);fetch(c.a,{method:"POST",credentials:"same-origin",body:b}).then(function(r){return r.json();}).then(function(j){cb(j&&j.state);}).catch(function(){cb("");});}'
            . 'function stop(){if(t){clearInterval(t);t=null;}var h=document.querySelector(".mgd-ui-wait");if(h)h.hidden=true;}'
            . 'function ok(){stop();var u=new URL(location.href);u.searchParams.set("mgd_acc","ok");location.replace(u.toString());}'
            . 'function fail(){stop();if(d.showModal&&!d.open)d.showModal();}'
            . 'function tick(){ask(function(s){if(s==="connected")return ok();if(last||Date.now()-start>600000)return fail();if(w&&w.closed){last=true;setTimeout(tick,1500);}});}'
            . 'f.addEventListener("submit",function(){w=null;last=false;'
            // Tab selbst aufmachen, nur so sieht man ob er wieder zu ist, opener gleich kappen
            . 'try{w=window.open("","mgd_acc_tab");if(w){w.opener=null;f.target="mgd_acc_tab";f.removeAttribute("rel");}}catch(e){w=null;}'
            . 'if(!w){f.target="_blank";}var h=document.querySelector(".mgd-ui-wait");if(h)h.hidden=false;start=Date.now();if(t)clearInterval(t);t=setInterval(function(){if(!last)tick();},4000);});'
            . 'var r=d.querySelector("[data-mgd-acc-retry]");if(r)r.addEventListener("click",function(){d.close();var b=f.querySelector("button[type=submit]");if(b)b.click();});'
            . '})();</script>';
    }

    // nach Klick: Hinweis zeigen, beim Zurückkommen 1x neu laden (Wunsch Michael)
    private static function script(): string
    {
        return '<script>(function(){var f=document.querySelector("form[data-mgd-acc-connect]");if(!f)return;'
            . 'f.addEventListener("submit",function(){var w=document.querySelector(".mgd-ui-wait");if(w)w.hidden=false;'
            . 'setTimeout(function(){window.addEventListener("focus",function r(){window.removeEventListener("focus",r);setTimeout(function(){location.reload();},400);});},1500);});})();</script>';
    }

    // Meldung nach Trennen (?mgd_acc=off|fail)
    public static function message(array $get): string
    {
        return match ((string) ($get['mgd_acc'] ?? '')) {
            'off' => ToolsTexts::ACC_DISCONNECTED,
            'fail' => ToolsTexts::RETRY,
            default => '',
        };
    }
}
