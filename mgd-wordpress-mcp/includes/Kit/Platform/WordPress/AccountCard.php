<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Platform\WordPress;

use Mgd\WordPressMcp\Kit\Support\Text;

// Konto-Karte in MGD Tools > Übersicht (Kit 1.19), reines HTML, testbar
final class AccountCard
{
    // Farbe vom Status-Schild je Zustand (Tokens aus mgd-ui.css)
    public const TONE = ['connected' => 'ok', 'open' => 'accent', 'off' => 'warn', 'wait' => '', 'none' => ''];

    /** @param array{state:string,name:?string} $st */
    public static function html(array $st, string $nonceField, string $postUrl): string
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
            . $body . '</div></section>' . ($state === 'open' ? self::script() : '');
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
