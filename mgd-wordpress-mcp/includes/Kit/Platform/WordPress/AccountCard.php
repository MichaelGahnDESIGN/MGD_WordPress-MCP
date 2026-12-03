<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Platform\WordPress;

use Mgd\WordPressMcp\Kit\Support\Text;

// Konto-Karte in MGD Tools > Übersicht (Kit 1.19), reines HTML, testbar
final class AccountCard
{
    /** @param array{state:string,name:?string} $st */
    public static function html(array $st, string $nonceField, string $postUrl): string
    {
        $form = static fn (string $do, string $label, bool $primary, bool $newTab): string => '<form method="post" action="' . Text::e($postUrl) . '"' . ($newTab ? ' target="_blank" rel="noopener"' : '') . ' class="mgd-tools-inline">'
            . $nonceField . '<input type="hidden" name="action" value="' . AccountLink::ACTION . '"><input type="hidden" name="do" value="' . $do . '">'
            . '<button type="submit" class="button' . ($primary ? ' button-primary' : '') . '">' . Text::e($label) . '</button></form>';
        $link = static fn (string $path, string $label): string => '<a class="button" href="' . Text::e(AccountLink::BASE . $path) . '" target="_blank" rel="noopener">' . Text::e($label) . '</a>';
        $body = match ($st['state']) {
            'connected' => '<p class="mgd-tools-acc-state">' . Text::e(ToolsTexts::ACC_CONNECTED) . ' <strong>' . Text::e((string) ($st['name'] ?? '')) . '</strong></p>'
                . '<p class="mgd-tools-actions">' . $link('/app/updates', ToolsTexts::ACC_OPEN) . ' ' . $form('disconnect', ToolsTexts::ACC_DISCONNECT, false, false) . '</p>',
            'open' => '<p>' . Text::e(ToolsTexts::ACC_OPEN_TEXT) . '</p>'
                . '<p class="mgd-tools-actions">' . $form('connect', ToolsTexts::ACC_CONNECT, true, true) . ' ' . $link('/registrieren', ToolsTexts::ACC_REGISTER) . '</p>'
                . '<p class="mgd-tools-note">' . Text::e(ToolsTexts::ACC_HINT) . '</p>',
            'off' => '<p>' . Text::e(ToolsTexts::ACC_OFFLINE) . '</p>',
            default => '<p>' . Text::e(ToolsTexts::ACC_NEED_REPORT) . '</p>',
        };

        return '<section class="mgd-kit-section" aria-labelledby="mgd-tools-h-account"><h2 id="mgd-tools-h-account">' . Text::e(ToolsTexts::ACC_TITLE) . '</h2>' . $body . '</section>';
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
