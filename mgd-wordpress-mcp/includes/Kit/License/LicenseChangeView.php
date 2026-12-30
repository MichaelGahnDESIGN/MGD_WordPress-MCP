<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\License;

use Mgd\WordPressMcp\Kit\Install\InstallClient;
use Mgd\WordPressMcp\Kit\Support\Text;

// Frage nach der neuen Lizenz (Kit 1.37), gleiche Texte für WordPress, Shopware und JTL. Haken ist nie vorausgewählt
final class LicenseChangeView
{
    /**
     * Alles für die Anzeige, null = nichts zu fragen
     * @param array{type:string,terms:int} $lic BundledLicense::read()
     * @return array{version:string,installed:bool,declined:bool,title:string,text:string,box:string,accept:string,keep:string,read:string,url:string}|null
     */
    public static function data(?InstallClient $c, array $lic): ?array
    {
        try {
            $p = $c?->licensePrompt($lic['type'], $lic['terms']);
            if ($p === null) {
                return null;
            }
            $inst = $p['installed'];
            $text = [$inst ? '' : ($p['gpl'] ? LicenseChangeTexts::GPL : LicenseChangeTexts::OLD), sprintf(LicenseChangeTexts::MGD, $p['version'], $p['terms']), $p['free'] ? LicenseChangeTexts::FREE : '',
                LicenseChangeTexts::RULES, $inst ? LicenseChangeTexts::INSTALLED : LicenseChangeTexts::BACKUP];

            return ['version' => $p['version'], 'installed' => $inst, 'declined' => $p['declined'], 'title' => sprintf($inst ? LicenseChangeTexts::TITLE_INSTALLED : LicenseChangeTexts::TITLE, $p['version']),
                'text' => implode(' ', array_filter($text)), 'box' => LicenseChangeTexts::BOX,
                'accept' => !$inst && $c->autoReady() ? LicenseChangeTexts::ACCEPT_UPDATE : LicenseChangeTexts::ACCEPT,
                // schon installiert > "bleiben" gibt es nicht mehr
                'keep' => $inst ? '' : ($p['gpl'] ? LicenseChangeTexts::KEEP : LicenseChangeTexts::KEEP_OLD), 'read' => LicenseChangeTexts::READ, 'url' => sprintf(LicenseChangeTexts::URL, $p['terms'])];
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Zwei Formulare (annehmen / bleiben). Schon abgelehnt = eingeklappt
     * @param array<string,mixed> $d data()
     * @param string $hidden fertige versteckte Felder (Token, Aktion, Plugin)
     */
    public static function html(array $d, string $field, string $hidden, string $btn, string $primary, string $action = '', string $name = ''): string
    {
        $form = static fn (string $do, string $body): string => '<form method="post"' . ($action !== '' ? ' action="' . Text::e($action) . '"' : '') . '>' . $hidden
            . '<input type="hidden" name="' . $field . '" value="' . $do . '"><input type="hidden" name="' . $field . '_version" value="' . Text::e((string) $d['version']) . '">' . $body . '</form>';
        $title = ($name !== '' ? $name . ': ' : '') . $d['title'];
        $body = '<p>' . Text::e((string) $d['text']) . '</p>'
            . '<p><a href="' . Text::e((string) $d['url']) . '" target="_blank" rel="noopener noreferrer">' . Text::e((string) $d['read']) . '</a></p>'
            . $form('accept', '<p><label><input type="checkbox" name="' . $field . '_box" value="1" required> ' . Text::e((string) $d['box']) . '</label></p>'
                . '<p><button type="submit" class="' . $primary . '">' . Text::e((string) $d['accept']) . '</button></p>')
            . ($d['keep'] !== '' && !$d['declined'] ? $form('keep', '<p><button type="submit" class="' . $btn . '">' . Text::e((string) $d['keep']) . '</button></p>') : '');

        return $d['declined'] ? '<details class="mgd-kit-licchange"><summary>' . Text::e($title) . '</summary>' . $body . '</details>'
            : '<div class="mgd-kit-licchange"><h3>' . Text::e($title) . '</h3>' . $body . '</div>';
    }

    /**
     * Antwort verarbeiten (Rechte + Token prüft der Aufrufer)
     * @param array{type:string,terms:int} $lic BundledLicense::read()
     * @return array{ok:bool,update:bool,message:string} update = jetzt gleich aktualisieren
     */
    public static function handle(InstallClient $c, array $lic, mixed $do, mixed $version, bool $box): array
    {
        $v = is_string($version) ? $version : '';
        if ($do === 'keep') {
            $c->declineLicense($v);

            return ['ok' => true, 'update' => false, 'message' => LicenseChangeTexts::DECLINED];
        }
        $installed = ($c->licensePrompt($lic['type'], $lic['terms'])['installed'] ?? false) === true;
        if ($do !== 'accept' || !$c->acceptLicense($lic['type'], $v, $box, $lic['terms'])) {
            return ['ok' => false, 'update' => false, 'message' => $box ? 'Das hat nicht geklappt. Bitte lade die Seite neu und versuche es noch einmal.' : LicenseChangeTexts::NOT_YET];
        }
        $update = !$installed && $c->autoReady();

        return ['ok' => true, 'update' => $update, 'message' => $installed || $update ? LicenseChangeTexts::ACCEPTED : LicenseChangeTexts::ACCEPTED_MANUAL];
    }
}
