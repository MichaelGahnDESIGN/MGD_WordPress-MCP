<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Install;

// Schalter + Hinweis für die Update-/Einstellungsseite des Plugins (alle Systeme gleich)
final class Settings
{
    public const FIELD = 'mgd_install_report';
    public const ACTION = 'mgd_install_save';

    // Text aus der Endfassung der Rechtstexte (plugin-texte.md Nr. 1, 30.12.2026). Muss zu dem passen, was InstallClient::report() wirklich sendet
    public const HINT = 'Dafür brauchst du ein Konto auf theme.michael-gahn.de. Nach dem Einschalten sendet dein Server Domain, Installations-ID, Schlüssel, Produkt, Version und Shopsystem an theme.michael-gahn.de, technisch auch seine IP-Adresse. Es werden keine Daten deiner Kunden übertragen. '
        . 'Ob Dateien verändert sind, prüft das Produkt nur hier in deinem Shop. Du kannst die Funktion jederzeit ausschalten. Neue Versionen kannst du dann von Hand installieren.';

    public const LABEL = 'Automatische Updates';
    public const PRIVACY_URL = 'https://theme.michael-gahn.de/datenschutz';
    public const TERMS_URL = 'https://theme.michael-gahn.de/nutzungsbedingungen';

    public const CONTRACT = 'Eine neuere Version steht unter dem MGD-Lizenzvertrag, Fassung %d. Nimm sie im Konto unter „Datenschutz“ an, dann bekommst du sie hier als Update. Deine installierte Version läuft normal weiter.';
    public const CONTRACT_LINK = 'Im Konto ansehen';
    public const CONTRACT_URL = 'https://theme.michael-gahn.de/app/datenschutz';

    /** Hinweis auf eine offene Fassung (nur Pro), fertiges HTML, '' = nichts offen */
    public static function contractNote(InstallClient $c, string $name = ''): string
    {
        $n = $c->openContract();

        return $n === null ? '' : '<p class="mgd-kit-contract">' . self::e(($name !== '' ? $name . ': ' : '') . sprintf(self::CONTRACT, $n))
            . ' <a href="' . self::CONTRACT_URL . '" target="_blank" rel="noopener noreferrer">' . self::CONTRACT_LINK . '</a></p>';
    }

    /** Links neben dem Schalter, fertiges HTML */
    public static function links(): string
    {
        return '<a href="' . self::PRIVACY_URL . '" target="_blank" rel="noopener noreferrer">Datenschutzerklärung</a>, <a href="' . self::TERMS_URL . '" target="_blank" rel="noopener noreferrer">Nutzungsbedingungen</a>';
    }

    // je Produkt eigene Feldnamen, sonst stören sich zwei MGD-Plugins im selben Admin
    public static function actionName(InstallClient $c): string
    {
        return self::ACTION . '_' . str_replace('-', '_', $c->product());
    }

    public static function fieldName(InstallClient $c): string
    {
        return self::FIELD . '_' . str_replace('-', '_', $c->product());
    }

    /** @param string $csrfField fertiges Hidden-Feld mit dem CSRF-Token des Systems */
    public static function render(InstallClient $c, string $csrfField): string
    {
        $on = $c->isEnabled();

        return '<form method="post" class="mgd-install">' . $csrfField
            . '<input type="hidden" name="' . self::actionName($c) . '" value="1">'
            . '<label><input type="checkbox" name="' . self::fieldName($c) . '" value="1"' . ($on ? ' checked' : '') . '> ' . self::e(self::LABEL) . '</label>'
            . '<p class="small text-muted description">' . self::e(self::HINT) . '</p>'
            . '<p class="small">' . self::links() . '</p>'
            . '<p class="small">' . self::e($c->status()) . '</p>' . self::contractNote($c)
            . '<button type="submit" class="btn button mgd-ui-btn mgd-ui-btn--primary">Speichern</button></form>';
    }

    /**
     * POST auswerten. CSRF + Rechte prüft der Aufrufer VORHER.
     * @param array<string,mixed> $post
     * @return bool true = Formular war gemeint und gespeichert
     */
    public static function handle(InstallClient $c, array $post): bool
    {
        if (($post[self::actionName($c)] ?? '') !== '1') {
            return false;
        }
        $c->setEnabled(($post[self::fieldName($c)] ?? '') === '1');

        return true;
    }

    private static function e(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
