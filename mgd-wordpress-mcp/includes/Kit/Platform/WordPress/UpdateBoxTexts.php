<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Platform\WordPress;

// Texte für den Kasten unter Aktualisierungen, kurz und ohne Fachwörter
final class UpdateBoxTexts
{
    public const TITLE = 'MGD Tools';
    public const LEAD = 'Hier suchst du gezielt nach neuen Versionen deiner MGD-Plugins und -Themes.';
    public const SEARCH = 'Nach MGD-Updates suchen';
    public const FOUND = 'Update gefunden: %d MGD-Produkt(e) können aktualisiert werden. Scrolle nach unten, dort steht die Liste.';
    public const FOUND_MANUAL = 'Neue Version gefunden: %d MGD-Produkt(e). Automatische Updates sind dafür aus oder angehalten. Unter MGD Tools findest du mit „Jetzt prüfen“ den Download zum Selbst-Einspielen.';
    public const NONE = 'Neueste Version. Für deine MGD-Produkte gibt es gerade nichts Neues.';
    public const RETRY = 'Das hat nicht geklappt. Bitte lade die Seite neu und versuche es noch einmal.';
    public const ROW_ACCOUNT = 'Konto';
    public const ROW_DOMAIN = 'Domain';
    public const ROW_LICENSE = 'Lizenz';
    public const ROW_PRIVATE = 'Private Produkte';
    public const CONNECTED = 'Verbunden als %s';
    public const NOT_CONNECTED = 'Diese Seite ist noch nicht im Lizenzsystem eingetragen.';
    public const OFFLINE = 'theme.michael-gahn.de ist gerade nicht erreichbar. Bitte später noch einmal versuchen.';
    public const UNKNOWN = 'Gerade nicht abrufbar. Bitte später noch einmal versuchen.';
    public const DOMAIN_OK = 'Domain bestätigt';
    public const DOMAIN_NO = 'Domain noch nicht bestätigt. Das passiert beim Eintragen im Lizenzsystem.';
    public const LICENSE_PAID = 'Bezahlte Lizenz';
    public const LICENSE_FREE = 'Gratis (öffnet keine privaten Produkte)';
    public const PRIVATE_OK = 'Du hast Zugriff auf alle privaten Produkte.';
    public const PRIVATE_NO = 'Noch keine Freigabe für: %s. Ohne Freigabe klappt der Download nicht. Bitte melde dich bei uns.';
    public const REGISTER = 'Diese Seite im Lizenzsystem eintragen';
    public const REGISTER_HINT = 'Es öffnet sich ein neuer Tab. Dort meldest du dich an und bestätigst die Verbindung.';
    public const NEED_REPORT = 'Schalte zuerst unter MGD Tools „Automatische Updates“ ein. Danach erscheint hier der Knopf zum Eintragen.';
}
