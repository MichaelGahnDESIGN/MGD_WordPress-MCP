<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\License;

// Texte Status-Karte (Art, Paket, Status ...), gleich für WP, JTL, Shopware (von WP ToolsTexts übernommen, Wortlaut unverändert)
final class LicenseCardTexts
{
    public const FREE = 'Free';
    public const PRO = 'Pro';
    public const VALID_UNTIL = 'Gültig bis %s';
    public const VALID = 'Gültig';
    public const EXPIRED = 'Abgelaufen';
    public const INVALID = 'Ungültig';
    public const NONE = 'Nicht eingetragen';
    public const NOT_INCLUDED = 'Nicht in deiner Lizenz enthalten';
    public const GRACE = 'Gültig (letzter geprüfter Stand)';
    public const NO_PRO = 'Keine Pro-Version';
    // eigene Lizenzseite (Themes)
    public const OWN_ART = 'Eigene Lizenz';
    public const OWN_WHERE = 'Reiter „Lizenzen“';
    public const OWN_WHAT = 'Pro mit eigenem Lizenzcode';
    public const UNKNOWN = 'Unbekannt';
    public const CARD = 'Deine Lizenz';
    public const ART = 'Art';
    public const PACKAGE = 'Paket';
    public const STATUS = 'Status';
    public const UNTIL = 'Gültig bis';
    public const DOMAIN = 'Domain';
    public const LAST_CHECK = 'Zuletzt geprüft';
    public const KEY_COPY = 'Schlüssel kopieren';
    public const KEY_COPIED = 'Der Schlüssel ist in der Zwischenablage.';
    public const PRO_SECTION = 'Pro-Lizenz';
    // Pro buchen Knopf
    public const BUY = 'Pro buchen';
    public const BUY_HINT = 'Öffnet theme.michael-gahn.de in einem neuen Tab.';
    // Paket-Namen wie auf theme.michael-gahn.de
    public const PACKAGES = ['mgd-pro-all' => 'Alle Pro-Funktionen'];

    public static function forScript(): array
    {
        return [
            'card' => self::CARD, 'art' => self::ART, 'package' => self::PACKAGE, 'status' => self::STATUS, 'until' => self::UNTIL,
            'domain' => self::DOMAIN, 'lastCheck' => self::LAST_CHECK, 'keyCopy' => self::KEY_COPY, 'keyCopied' => self::KEY_COPIED,
        ];
    }
}
