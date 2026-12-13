<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\License;

use Mgd\WordPressMcp\Kit\Support\Text;

// Free-Lizenz-Karte als HTML (WordPress + JTL), Shopware baut dieselben Daten in Vue
// Schlüssel steht NIE im HTML, nur verdeckt. Anzeigen/Kopieren holt per fetch (POST) beim Server
final class FreeLicenseView
{
    // Kennung für den Knopf "Pro-Schlüssel kopieren" (JTL), Free-Zeilen heißen free:<produkt>
    public const REF_PRO = 'pro';

    /**
     * @param list<array{product:string,name:string,domain:string,installId:string,lastPing:int,state:string,mask:string}> $rows aus FreeLicense::describe
     * @param array{url:string,fields:array<string,string>,param:string,reply:string,btn:string,tokenName?:string} $req wie der Browser den Schlüssel holt (tokenName = Hidden-Feld mit dem CSRF-Token auf der Seite, JTL)
     * @param string $noPro Satz zum Pro-Teil, '' = nix
     */
    public static function html(array $rows, string $domain, array $req, string $noPro = ''): string
    {
        $body = '';
        foreach ($rows as $r) {
            $body .= self::row($r, $req['btn']);
        }
        $table = $rows === []
            ? '<p>' . Text::e(FreeLicenseTexts::NONE) . '</p>'
            : '<table class="mgd-ui-table mgd-fk__table"><thead><tr><th scope="col">' . Text::e(FreeLicenseTexts::COL_PLUGIN) . '</th><th scope="col">' . Text::e(FreeLicenseTexts::COL_ID)
                . '</th><th scope="col">' . Text::e(FreeLicenseTexts::COL_LAST) . '</th><th scope="col">' . Text::e(FreeLicenseTexts::COL_KEY) . '</th></tr></thead><tbody>' . $body . '</tbody></table>';

        return '<style>' . self::css() . '</style>'
            . '<section class="mgd-kit-section mgd-ui-card mgd-fk" aria-labelledby="mgd-fk-h" data-mgd-fk><h2 id="mgd-fk-h">' . Text::e(FreeLicenseTexts::TITLE) . '</h2>'
            . '<p class="mgd-fk__intro">' . Text::e(FreeLicenseTexts::INTRO) . '</p>'
            . '<p class="mgd-fk__domain"><strong>' . Text::e(FreeLicenseTexts::DOMAIN) . ':</strong> ' . Text::e($domain !== '' ? $domain : FreeLicenseTexts::NEVER) . '</p>'
            . ($rows === [] ? $table : '<details class="mgd-fk__fold"><summary>' . Text::e(FreeLicenseTexts::FOLD) . '</summary>' . $table . '</details>')
            . ($noPro !== '' ? '<p class="mgd-fk__nopro">' . Text::e($noPro) . '</p>' : '')
            . '</section>';
    }

    /** @param array{product:string,name:string,domain:string,installId:string,lastPing:int,state:string,mask:string} $r */
    private static function row(array $r, string $btn): string
    {
        $label = static fn (string $l): string => ' data-label="' . Text::e($l) . '"';
        $id = $r['installId'] !== '' ? '<code>' . Text::e($r['installId']) . '</code>' : Text::e(FreeLicenseTexts::NEVER);
        $last = $r['lastPing'] > 0 ? Text::e(self::date($r['lastPing'])) : Text::e(FreeLicenseTexts::NEVER);
        $key = match ($r['state']) {
            'ready' => '<span class="mgd-fk__val" data-mgd-fk-val data-mask="' . Text::e($r['mask']) . '">' . Text::e($r['mask']) . '</span>'
                . '<span class="mgd-fk__btns"><button type="button" class="' . Text::e($btn) . '" data-mgd-fk-show>' . Text::e(FreeLicenseTexts::SHOW) . '</button>'
                . '<button type="button" class="' . Text::e($btn) . '" data-mgd-fk-copy>' . Text::e(FreeLicenseTexts::COPY) . '</button></span>'
                . '<span class="mgd-fk__msg" role="status" aria-live="polite" data-mgd-fk-msg></span>',
            'off' => Text::e(FreeLicenseTexts::OFF),
            default => Text::e(FreeLicenseTexts::WAIT),
        };
        $ref = $r['state'] === 'ready' ? ' data-mgd-fk-row data-ref="free:' . Text::e($r['product']) . '"' : '';

        return '<tr' . $ref . '><th scope="row">' . Text::e($r['name']) . '</th><td' . $label(FreeLicenseTexts::COL_ID) . '>' . $id . '</td><td' . $label(FreeLicenseTexts::COL_LAST) . '>' . $last
            . '</td><td' . $label(FreeLicenseTexts::COL_KEY) . '>' . $key . '</td></tr>';
    }

    private static function date(int $ts): string
    {
        return function_exists('wp_date') ? (string) \wp_date('d.m.Y H:i', $ts) : gmdate('d.m.Y H:i', $ts);
    }

    // nur Tokens aus mgd-tokens.css, Knöpfe mind. 44px
    private static function css(): string
    {
        return '.mgd-fk__next{margin:var(--mgd-ui-space-3) 0;padding:var(--mgd-ui-space-3) var(--mgd-ui-space-4);border-radius:var(--mgd-ui-radius-md);background:var(--mgd-ui-info-bg);border:1px solid var(--mgd-ui-info-border);max-width:70ch}'
            . '.mgd-fk__fold>summary{cursor:pointer;min-height:44px;display:flex;align-items:center;font-weight:600;color:var(--mgd-ui-heading)}.mgd-fk__fold[open]>summary{margin-bottom:var(--mgd-ui-space-3)}'
            . '.mgd-fk__intro,.mgd-fk__domain,.mgd-fk__nopro{margin:0 0 var(--mgd-ui-space-3)}'
            . '.mgd-fk__table th[scope=row]{white-space:nowrap}.mgd-fk__table code{word-break:break-all;font-size:var(--mgd-ui-text-xs)}'
            . '.mgd-fk__val{display:block;margin:0 0 var(--mgd-ui-space-2);font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:var(--mgd-ui-text-sm);word-break:break-all;color:var(--mgd-ui-heading)}'
            . '.mgd-fk__btns{display:inline-flex;flex-wrap:wrap;gap:var(--mgd-ui-space-2)}'
            . '.mgd-fk__btns .button,.mgd-fk__btns .btn,.mgd-fk__btns .mgd-ui-btn{min-height:44px;min-width:44px}'
            . '.mgd-fk__msg{display:block;margin-top:var(--mgd-ui-space-2);color:var(--mgd-ui-text-muted);font-size:var(--mgd-ui-text-sm)}';
    }

    /**
     * Skript: Anzeigen (30 s sichtbar), Kopieren (ClipboardItem mit Promise für Safari, sonst sichtbar + Hinweis)
     * @param array{url:string,fields:array<string,string>,param:string,reply:string,btn:string,tokenName?:string} $req
     */
    public static function script(array $req): string
    {
        $cfg = (string) json_encode([
            'url' => $req['url'], 'fields' => $req['fields'], 'param' => $req['param'], 'reply' => $req['reply'], 'tokenName' => $req['tokenName'] ?? '',
            'texts' => FreeLicenseTexts::forScript(), 'secs' => FreeLicense::SHOW_SECONDS,
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return '<script>(function(c){var box=document.querySelector("[data-mgd-fk]");if(!box||box.dataset.ready)return;box.dataset.ready="1";'
            // Schlüssel beim Server holen (WP = JSON, JTL = Seite mit verstecktem Feld)
            . 'var get=function(ref){var f=new FormData();for(var k in c.fields){f.append(k,c.fields[k]);}'
            . 'if(c.tokenName){var t=document.querySelector("input[name=\\""+c.tokenName+"\\"]");if(t){f.append(c.tokenName,t.value);}}f.append(c.param,ref);'
            . 'return fetch(c.url||location.href,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){'
            . 'if(c.reply==="json"){return r.json().then(function(j){if(!j||!j.success||!j.data)throw 0;return j.data.key;});}'
            . 'return r.text().then(function(t){var e=new DOMParser().parseFromString(t,"text/html").querySelector("[data-mgd-fk-reply]");if(!e)throw 0;return e.getAttribute("data-mgd-fk-reply");});'
            . '}).then(function(k){if(typeof k!=="string"||!/^[A-Za-z0-9_.-]{20,5000}$/.test(k))throw 0;return k;});};'
            . 'var wire=function(row){var ref=row.getAttribute("data-ref");var val=row.querySelector("[data-mgd-fk-val]");var show=row.querySelector("[data-mgd-fk-show]");var copy=row.querySelector("[data-mgd-fk-copy]");var msg=row.querySelector("[data-mgd-fk-msg]");var timer=0;'
            . 'var hide=function(){clearTimeout(timer);if(val){val.textContent=val.getAttribute("data-mask");}if(show){show.textContent=c.texts.show;show.setAttribute("aria-pressed","false");}};'
            . 'var reveal=function(k){if(val){val.textContent=k;}show.textContent=c.texts.hide;show.setAttribute("aria-pressed","true");clearTimeout(timer);timer=setTimeout(hide,c.secs*1000);};'
            . 'show.setAttribute("aria-pressed","false");'
            . 'show.addEventListener("click",function(){msg.textContent="";if(show.getAttribute("aria-pressed")==="true"){hide();return;}get(ref).then(function(k){reveal(k);msg.textContent=c.texts.autoHide;},function(){msg.textContent=c.texts.retry;});});'
            . 'var ok=function(){msg.textContent=c.texts.copied;};'
            . 'copy.addEventListener("click",function(){msg.textContent="";var p=get(ref);'
            . 'if(window.isSecureContext&&window.ClipboardItem&&navigator.clipboard&&navigator.clipboard.write){navigator.clipboard.write([new ClipboardItem({"text/plain":p.then(function(k){return new Blob([k],{type:"text/plain"});})})]).then(ok,function(){p.then(function(k){reveal(k);msg.textContent=c.texts.copyFail;},function(){msg.textContent=c.texts.retry;});});return;}'
            . 'p.then(function(k){var t=document.createElement("textarea");t.value=k;t.style.position="fixed";t.style.opacity="0";document.body.appendChild(t);t.select();var d=false;try{d=document.execCommand("copy");}catch(e){}t.value="";t.remove();if(d){ok();}else{reveal(k);msg.textContent=c.texts.copyFail;}},function(){msg.textContent=c.texts.retry;});});};'
            . 'Array.prototype.forEach.call(box.querySelectorAll("[data-mgd-fk-row]"),wire);'
            // Pro-Schlüssel kopieren (JTL), liegt in der Status-Karte daneben
            . 'Array.prototype.forEach.call(document.querySelectorAll("[data-mgd-fk-prokey]"),function(b){if(b.dataset.ready)return;b.dataset.ready="1";var m=b.parentNode.querySelector("[data-mgd-fk-msg]");'
            . 'b.addEventListener("click",function(){m.textContent="";var p=get("pro");var ok=function(){m.textContent=c.texts.copied;};var fail=function(){m.textContent=c.texts.retry;};'
            . 'if(window.isSecureContext&&window.ClipboardItem&&navigator.clipboard&&navigator.clipboard.write){navigator.clipboard.write([new ClipboardItem({"text/plain":p.then(function(k){return new Blob([k],{type:"text/plain"});})})]).then(ok,fail);return;}'
            . 'p.then(function(k){var t=document.createElement("textarea");t.value=k;t.style.position="fixed";t.style.opacity="0";document.body.appendChild(t);t.select();var d=false;try{d=document.execCommand("copy");}catch(e){}t.value="";t.remove();d?ok():fail();},fail);});});'
            . '})(' . $cfg . ');</script>';
    }
}
