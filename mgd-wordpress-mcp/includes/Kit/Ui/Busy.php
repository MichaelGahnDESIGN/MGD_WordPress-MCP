<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Ui;

// Rückmeldung bei Knopfdruck: Knopf aus, Text "Einen Moment …", Ansage für Screenreader. Gilt für alle Formulare im Kit-Rahmen
// Formulare in neuem Tab (target=_blank) und Formulare ohne Submit bleiben unberührt
final class Busy
{
    public const WAIT = 'Einen Moment …';

    public static function script(): string
    {
        return '<script>(function(){var r=document.querySelector(".mgd-ui");if(!r||r.dataset.busy)return;r.dataset.busy="1";'
            . 'var live=document.createElement("p");live.className="screen-reader-text";live.setAttribute("role","status");live.setAttribute("aria-live","polite");r.appendChild(live);'
            . 'r.addEventListener("submit",function(e){var f=e.target;if(!f||f.tagName!=="FORM"||f.target==="_blank"||e.defaultPrevented)return;'
            . 'var s=e.submitter||f.querySelector("[type=submit]");if(!s)return;var all=f.querySelectorAll("button,input[type=submit]");'
            . 'live.textContent=' . json_encode(self::WAIT) . ';'
            // erst nach dem Absenden sperren, sonst geht der Wert (name/value) des Knopfs verloren
            . 'setTimeout(function(){all.forEach(function(b){b.disabled=true});s.setAttribute("aria-busy","true");if(s.tagName==="BUTTON"){s.dataset.old=s.textContent;s.textContent=' . json_encode(self::WAIT) . ';}},0);});'
            // Zurück-Button im Browser: Knöpfe wieder frei
            . 'window.addEventListener("pageshow",function(e){if(e.persisted){r.querySelectorAll("button[disabled]").forEach(function(b){b.disabled=false;b.removeAttribute("aria-busy");if(b.dataset.old){b.textContent=b.dataset.old}});}});'
            . '})();</script>';
    }
}
