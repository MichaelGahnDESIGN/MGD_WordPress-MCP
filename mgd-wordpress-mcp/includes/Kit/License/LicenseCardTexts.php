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
    public const NEXT = 'Nächster Schritt';
    // Wo man den Schlüssel bekommt (Kundenkonto)
    private const ACCOUNT = 'theme.michael-gahn.de unter „Meine Lizenzen“';
    // eigene Lizenzseite (Themes)
    public const OWN_ART = 'Eigene Lizenz';
    public const OWN_WHERE = 'Reiter „Lizenzen“';
    public const OWN_WHAT = 'Pro mit eigenem Lizenzcode';
    public const UNKNOWN = 'Unbekannt';
    public const CARD = 'Dein Stand';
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
    public const MANAGE = 'Konto verwalten';
    public const BUY_HINT = 'Öffnet theme.michael-gahn.de in einem neuen Tab.';
    // Paket-Namen wie auf theme.michael-gahn.de
    public const PACKAGES = ['mgd-pro-all' => 'Alle Pro-Funktionen', 'mgd-pro-all-jtl5' => 'Alle Pro-Funktionen', 'mgd-pro-all-shopware6' => 'Alle Pro-Funktionen'];

    /** Lesbarer Paketname statt SKU: bekannte Namen, sonst aus der SKU gebaut (mgd-login-pro > Login Pro) */
    public static function packageName(string $sku, array $known = []): string
    {
        if ($sku === '') {
            return '–';
        }
        if (isset(self::PACKAGES[$sku])) {
            return self::PACKAGES[$sku];
        }
        if (isset($known[$sku]) && $known[$sku] !== '') {
            return $known[$sku];
        }
        $parts = array_values(array_filter(explode('-', (string) preg_replace('/^mgd-/', '', $sku))));
        $parts = array_map(static fn (string $w): string => strtoupper($w) === 'JTL5' || $w === 'jtl' ? 'JTL' : ucfirst($w), $parts);

        return $parts === [] ? $sku : implode(' ', $parts);
    }

    /**
     * Was soll der Nutzer als Nächstes tun? Leer = alles ok. Nie mit Schlüssel
     * @param array{valid:bool,reason:string} $state
     */
    public static function nextStep(array $state, bool $hasToken): string
    {
        if ($state['valid']) {
            return '';
        }
        if (!$hasToken || in_array($state['reason'], ['no_token', 'disabled'], true)) {
            return 'Schlüssel aus ' . self::ACCOUNT . ' kopieren und hier eintragen. Einen Gratis-Schlüssel löst du dort mit „Gratis-Lizenz einlösen“ ein.';
        }

        return match ($state['reason']) {
            'unreachable' => 'Der Lizenzserver ist gerade nicht erreichbar. Warte kurz und lade die Seite neu.',
            'token_expired' => 'Die Lizenz ist abgelaufen. Verlängere sie in ' . self::ACCOUNT . ' und trage den neuen Schlüssel hier ein.',
            'token_revoked' => 'Die Lizenz ist beendet. Schau in ' . self::ACCOUNT . ' nach oder melde dich bei uns.',
            'domain_mismatch' => 'Der Schlüssel gehört zu einer anderen Domain. Trage diese Domain in ' . self::ACCOUNT . ' ein oder nimm einen Schlüssel für diese Seite.',
            default => 'Der gespeicherte Schlüssel passt nicht. Entferne ihn hier und trage den vollständigen Schlüssel aus ' . self::ACCOUNT . ' neu ein.',
        };
    }

    public const WATERMARK = 'Dieses Paket gehört zu Lizenz %s.';

    public static function forScript(): array
    {
        return [
            'card' => self::CARD, 'art' => self::ART, 'package' => self::PACKAGE, 'status' => self::STATUS, 'until' => self::UNTIL,
            'next' => self::NEXT, 'domain' => self::DOMAIN, 'lastCheck' => self::LAST_CHECK, 'keyCopy' => self::KEY_COPY, 'keyCopied' => self::KEY_COPIED,
        ];
    }
}
