<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\License;

// Texte der Free-Lizenz-Karte, gleich für WordPress, JTL und Shopware
final class FreeLicenseTexts
{
    // Knopf zum Aufklappen der Tabelle
    public const FOLD = 'Installations-IDs und Schlüssel anzeigen';
    public const TITLE = 'Free-Lizenz';
    public const INTRO = 'Mit diesem Schlüssel erkennen wir deine Installation. Du brauchst ihn nur, wenn wir dir bei einer Frage helfen sollen. Gib Schlüssel und Installations-ID nicht öffentlich weiter.';
    public const COL_PLUGIN = 'Plugin';
    public const COL_ID = 'Installations-ID';
    public const COL_LAST = 'Zuletzt gemeldet';
    public const COL_KEY = 'Free-Schlüssel';
    public const DOMAIN = 'Domain';
    public const SHOW = 'Anzeigen';
    public const HIDE = 'Verbergen';
    public const COPY = 'Kopieren';
    public const COPIED = 'Der Schlüssel ist in der Zwischenablage.';
    public const COPY_FAIL = 'Kopieren hat nicht geklappt. Der Schlüssel steht jetzt sichtbar da, bitte mit Strg+C (Mac: Cmd+C) kopieren.';
    public const RETRY = 'Das hat nicht geklappt. Bitte lade die Seite neu und versuche es noch einmal.';
    public const AUTO_HIDE = 'Der Schlüssel wird nach 30 Sekunden wieder verdeckt.';
    public const OFF = 'Die Meldung ist ausgeschaltet, darum gibt es keinen Free-Schlüssel. Schalte „Installation melden“ ein. Bei der nächsten Meldung bekommst du ihn.';
    public const WAIT = 'Noch kein Schlüssel. Du bekommst ihn bei der ersten Meldung an theme.michael-gahn.de. Das passiert von selbst, sobald du im Admin-Bereich bist oder nach Updates suchst.';
    public const NONE = 'Hier gibt es noch nichts zu melden. Sobald ein MGD-Plugin mit Meldung aktiv ist, steht es hier.';
    public const NO_PRO = 'Für dieses Plugin gibt es noch keine Pro-Funktionen.';
    public const NO_PRO_MANY = 'Für deine MGD-Plugins gibt es noch keine Pro-Funktionen.';
    // Themes: Pro hat eigene Lizenzseite beim Plugin, %s = Name
    public const OWN_PRO = 'Den Lizenzcode für Pro trägst du bei %s im Reiter „Lizenzen“ ein.';
    public const NEVER = '–';

    /** Texte fürs Skript bzw. die Shopware-Seite */
    public static function forScript(): array
    {
        return ['show' => self::SHOW, 'hide' => self::HIDE, 'copied' => self::COPIED, 'copyFail' => self::COPY_FAIL, 'retry' => self::RETRY, 'autoHide' => self::AUTO_HIDE];
    }
}
