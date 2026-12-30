<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\License;

// Texte für "Lizenztexte" im Hub (WordPress, JTL, Shopware gleich)
final class LegalTextsTexts
{
    public const TITLE = 'Lizenztexte';
    public const INTRO = 'Für dein installiertes Paket gilt die Lizenzdatei, die darin liegt. Neue Fassungen bekommst du mit dem nächsten Update.';
    public const INSTALLED = 'In deinem Paket';
    public const CURRENT = 'Aktuelle Texte für Konto, Updates und neue Versionen';
    public const NONE = 'In diesem Paket liegt keine Lizenzdatei. Welche Lizenz gilt, steht in der Übersicht.';
    public const NOTES = 'Hinweise von Michael Gahn DESIGN';
    public const SHOW = 'Text anzeigen';
    public const OPEN = 'Im Browser öffnen';
    public const ALL = 'Übersicht: welches Produkt hat welche Lizenz?';
    public const VERSION = 'Version %d';
    public const SINCE = 'seit %s';
    public const OFFLINE = 'Die aktuellen Texte konnten gerade nicht geladen werden. Du findest sie auf theme.michael-gahn.de.';
    public const TYPES = [
        'mgd' => 'MGD-Lizenzvertrag',
        'gpl2' => 'GPL-2.0-or-later',
        'gpl3' => 'GPL-3.0-or-later',
        'other' => 'Eigene Lizenz, siehe Text',
        'none' => 'Keine Lizenzdatei gefunden',
    ];

    /** Alles für die Shopware-Oberfläche @return array<string,string> */
    public static function all(): array
    {
        return ['title' => self::TITLE, 'intro' => self::INTRO, 'installed' => self::INSTALLED, 'current' => self::CURRENT, 'none' => self::NONE,
            'notes' => self::NOTES, 'show' => self::SHOW, 'open' => self::OPEN, 'all' => self::ALL, 'offline' => self::OFFLINE];
    }

    /** @param array{version:int,date:string} $t */
    public static function version(array $t): string
    {
        return sprintf(self::VERSION, $t['version']) . ($t['date'] !== '' ? ' ' . sprintf(self::SINCE, $t['date']) : '');
    }
}
