<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Platform\WordPress;

// alle Texte von MGD Tools an einem Ort (Freigabe Michael: docs/plans/MGD-TOOLS-TEXTE-FREIGABE.md)
final class ToolsTexts
{
    public const LICENSE_CHANGE = 'Neue Lizenz';
    public const MENU = 'MGD Tools';
    public const OVERVIEW = 'Übersicht und Updates';
    public const OVERVIEW_H1 = 'Deine MGD-Plugins';
    // Kopf (Text 51) und Abzeichen Fehler (Text 52), Freigabe offen
    public const INTRO = 'Alle Plugins von Michael Gahn DESIGN an einem Ort: Updates, Lizenz und Einstellungen.';
    public const ERROR_BADGE = 'Fehler';
    public const LICENSE = 'Lizenz';
    public const CATALOG = 'Weitere Plugins';
    // Zwischenüberschriften im Untermenü
    public const GROUP_ACCOUNT = 'Konto und Lizenz';
    public const GROUP_PLUGINS = 'Plugins';
    public const GROUP_MORE = 'Weitere';
    public const COLS = ['Plugin', 'Installiert', 'Neueste', 'Status', 'Lizenz', 'Update-Prüfung', 'Aktionen'];
    public const CURRENT = 'Aktuell';
    public const NEWER = 'Update verfügbar';
    public const UNKNOWN = \Mgd\WordPressMcp\Kit\License\LicenseCardTexts::UNKNOWN;
    public const CHECK_OK = 'Klappt, zuletzt am %s';
    public const CHECK_OK_NODATE = 'Klappt';
    public const CHECK_FAIL = 'Hat am %s nicht geklappt. WordPress versucht es später noch einmal.';
    public const CHECK_NONE = 'Noch keine Update-Datei veröffentlicht. Das ist normal bei neuen Plugins.';
    public const CHECK_OFF = 'Nicht eingerichtet';
    public const CHECK_NOW = 'Jetzt prüfen';
    public const CHECKED = 'Updates und Lizenz werden für alle MGD-Plugins neu geprüft.';
    public const SETTINGS = 'Einstellungen';
    public const DETAILS = 'Details';
    public const UPDATE_LINK = 'Zu den Plugins';
    public const INSTALL = 'Automatische Updates';
    public const MANUAL_LINK = 'Neueste Version herunterladen';
    public const CHECK_PAUSED = 'Kein automatischer Check. „Jetzt prüfen“ sieht einmal nach.';
    public const AUTO_NEEDED = 'Dieses Update gibt es hier nicht automatisch: Schalte dafür „Automatische Updates“ ein und verbinde die Website mit deinem Konto, oder lade die neue Version selbst herunter und spiele sie unter „Plugins“ ein. Bei veränderten Dateien setze das Plugin zuerst auf den Originalzustand zurück.';
    public const LICENSE_INTRO = 'Trag deinen Lizenzschlüssel hier einmal ein. Er gilt für alle MGD-Plugins auf dieser Website.';
    public const LICENSE_UNLOCKS = 'Dieser Schlüssel schaltet frei:';
    public const LICENSE_OFF = 'Für deine MGD-Plugins gibt es noch keine Pro-Funktionen.';
    public const LICENSE_ELSEWHERE = 'Die Lizenz verwaltest du unter MGD Tools › Lizenz.';
    public const MOVED = 'Die MGD-Plugins findest du jetzt gesammelt im Menü „MGD Tools“.';
    // Lizenz je Plugin + an/aus (Kit 1.16.0, freigegeben von Michael 26.11.: docs/plans/MGD-TOOLS-AKTIVIEREN-LIZENZ-ENTWURF.md)
    public const LIC_FREE = \Mgd\WordPressMcp\Kit\License\LicenseCardTexts::FREE;
    public const LIC_PRO = \Mgd\WordPressMcp\Kit\License\LicenseCardTexts::PRO;
    public const LIC_VALID_UNTIL = \Mgd\WordPressMcp\Kit\License\LicenseCardTexts::VALID_UNTIL;
    public const LIC_VALID = \Mgd\WordPressMcp\Kit\License\LicenseCardTexts::VALID;
    public const LIC_EXPIRED = \Mgd\WordPressMcp\Kit\License\LicenseCardTexts::EXPIRED;
    public const LIC_INVALID = \Mgd\WordPressMcp\Kit\License\LicenseCardTexts::INVALID;
    public const LIC_NONE = \Mgd\WordPressMcp\Kit\License\LicenseCardTexts::NONE;
    public const LIC_NOT_INCLUDED = \Mgd\WordPressMcp\Kit\License\LicenseCardTexts::NOT_INCLUDED;
    public const LIC_GRACE = \Mgd\WordPressMcp\Kit\License\LicenseCardTexts::GRACE;
    // Wasserzeichen im Pro-Paket, nur die letzten 4 Zeichen
    public const LIC_WATERMARK = \Mgd\WordPressMcp\Kit\License\LicenseCardTexts::WATERMARK;
    public const LIC_NO_PRO = \Mgd\WordPressMcp\Kit\License\LicenseCardTexts::NO_PRO;
    public const LIC_CHECKED = 'Lizenz geprüft am %s. Das Ergebnis wird bis zu 24 Stunden gespeichert.';
    // gleicher Text wie auf der Karte in Weitere Plugins
    public const INACTIVE = 'Installiert, inaktiv';
    public const ACTIVATE = 'Aktivieren';
    public const DEACTIVATE = 'Deaktivieren';
    public const ACTIVATED = '%s ist jetzt aktiv.';
    public const DEACTIVATED = '%s ist jetzt deaktiviert.';
    public const ACTIVATE_FAIL = '%s konnte nicht aktiviert werden. Mehr dazu findest du unter „Plugins“.';
    // Primärfarbe (Kit 1.17, Texte C1-C11: docs/plans/MGD-TOOLS-FARBE-ENTWURF.md)
    public const SETTINGS_PAGE = 'Einstellungen';
    public const SETTINGS_INTRO = 'Hier stellst du ein, wie MGD Tools und alle MGD-Plugins in deinem WordPress-Admin aussehen.';
    // Kopfsatz Seitenrahmen (Kit 1.22), Freigabe offen
    public const CATALOG_INTRO = 'Entdecke weitere Plugins von Michael Gahn DESIGN für deine Website.';
    public const PLUGIN_INTRO = 'Hier stellst du %s ein.';
    public const ACCENT = 'Primärfarbe';
    public const ACCENT_FIELD = 'Farbe als Hex-Code';
    public const ACCENT_HELP = 'Gilt für das Menü MGD Tools und für Knöpfe, Abzeichen und Links aller MGD-Plugins. Die Schriftfarbe darauf wählt MGD Tools automatisch, damit alles gut lesbar bleibt.';
    public const PREVIEW = 'Vorschau';
    public const SAVE = 'Speichern';
    public const ACCENT_DEFAULT = 'Auf MGD-Rot zurücksetzen';
    public const ACCENT_SAVED = 'Die Primärfarbe ist gespeichert.';
    public const ACCENT_RESET = 'Die Primärfarbe ist wieder MGD-Rot.';
    public const ACCENT_LIGHT = 'Diese Farbe ist sehr hell. Links werden deshalb etwas dunkler dargestellt, damit sie gut lesbar bleiben.';
    public const ACCENT_BAD = 'Bitte wähle eine Farbe im Format #rrggbb.';
    // ein Hinweis + ein Schalter für alle (Kit 1.18), Texte neu seit Kit 1.37, Freigabe Michael offen
    public const NOTICE_ALL = 'Automatische Updates sind für deine MGD-Plugins%s ausgeschaltet. Du kannst sie mit deinem Konto auf theme.michael-gahn.de einschalten. Ohne Konto spielst du neue Versionen selbst ein, bitte sieh dann regelmäßig nach.';
    public const NOTICE_LINK = 'MGD Tools › Übersicht';
    public const INSTALL_ALL = 'Automatische Updates für alle MGD-Plugins';
    public const INSTALL_ALL_HINT = 'Dafür brauchst du ein Konto auf theme.michael-gahn.de. Nach dem Einschalten sendet dein Server Domain, Installations-ID, Schlüssel, Produkt, Version und Shopsystem an theme.michael-gahn.de, technisch auch seine IP-Adresse. Es werden keine Daten deiner Kunden übertragen. Ob Dateien verändert sind, prüfen die Plugins nur hier auf deiner Website. Du kannst die Funktion jederzeit ausschalten. Neue Versionen kannst du dann von Hand installieren.';
    public const INSTALL_ADVANCED = 'Erweitert: je Plugin einzeln';
    public const INSTALL_MIXED = 'Einige Plugins sind abweichend eingestellt (siehe Erweitert).';
    public const INSTALL_SAVED = 'Die Einstellung gilt jetzt für alle MGD-Plugins.';
    // Lizenz-Status-Karte (Kit 1.18, Texte zur Freigabe an Koordination)
    public const LIC_CARD = \Mgd\WordPressMcp\Kit\License\LicenseCardTexts::CARD;
    public const LIC_ART = \Mgd\WordPressMcp\Kit\License\LicenseCardTexts::ART;
    public const LIC_PACKAGE = \Mgd\WordPressMcp\Kit\License\LicenseCardTexts::PACKAGE;
    public const LIC_STATUS = \Mgd\WordPressMcp\Kit\License\LicenseCardTexts::STATUS;
    public const LIC_UNTIL = \Mgd\WordPressMcp\Kit\License\LicenseCardTexts::UNTIL;
    public const LIC_DOMAIN = \Mgd\WordPressMcp\Kit\License\LicenseCardTexts::DOMAIN;
    public const LIC_LAST_CHECK = \Mgd\WordPressMcp\Kit\License\LicenseCardTexts::LAST_CHECK;
    public const LIC_PER_PLUGIN = 'Freigeschaltet je Plugin';
    public const LIC_PER_LEAD = 'Welche Pro-Funktionen auf dieser Website laufen.';
    public const LIC_WITH_PRO = 'Plugins mit Pro';
    public const LIC_FREE_ONLY = 'Kostenlos, ohne Pro-Version';
    public const LIC_FREE_NOTE = 'Diese Plugins sind komplett kostenlos. Du musst hier nichts tun.';
    public const LIC_ON = 'Freigeschaltet';
    public const LIC_OFF = 'Nicht freigeschaltet';
    public const LIC_OWN = 'Eigener Lizenzcode';
    public const LIC_SEE_PRO = 'Pro ansehen';
    public const LIC_COL_PLUGIN = 'Plugin';
    public const LIC_COL_WHAT = 'Pro-Funktion';
    public const LIC_COL_ART = 'Lizenz';
    public const LIC_COL_INCLUDED = 'Enthalten';
    public const LIC_YES = 'Ja';
    public const LIC_NO = 'Nein';
    public const NAV_LABEL = 'Auf dieser Seite';
    public const NAV_STAND = 'Dein Stand';
    public const NAV_PLUGINS = 'Plugins';
    public const NAV_KEY = 'Schlüssel';
    public const NAV_FREE = 'Free-Lizenz';
    public const LIC_KEY_TITLE = 'Lizenzschlüssel eintragen';
    public const KEY_COPY = \Mgd\WordPressMcp\Kit\License\LicenseCardTexts::KEY_COPY;
    public const KEY_COPIED = \Mgd\WordPressMcp\Kit\License\LicenseCardTexts::KEY_COPIED;
    public const KEY_COPY_FAIL = 'Kopieren hat nicht geklappt. Der Schlüssel steht jetzt markiert im Feld, bitte mit Strg+C (Mac: Cmd+C) kopieren.';
    public const ERROR = 'Die Seite konnte gerade nicht geladen werden.';
    // Konto verbinden (Kit 1.19)
    public const ACC_TITLE = \Mgd\WordPressMcp\Kit\Account\AccountTexts::TITLE;
    public const ACC_CONNECTED = \Mgd\WordPressMcp\Kit\Account\AccountTexts::CONNECTED;
    public const ACC_OPEN_TEXT = \Mgd\WordPressMcp\Kit\Account\AccountTexts::OPEN_TEXT;
    public const ACC_CONNECT = \Mgd\WordPressMcp\Kit\Account\AccountTexts::CONNECT;
    public const ACC_REGISTER = \Mgd\WordPressMcp\Kit\Account\AccountTexts::REGISTER;
    public const ACC_OPEN = \Mgd\WordPressMcp\Kit\Account\AccountTexts::OPEN;
    public const ACC_DISCONNECT = \Mgd\WordPressMcp\Kit\Account\AccountTexts::DISCONNECT;
    public const ACC_DISCONNECTED = \Mgd\WordPressMcp\Kit\Account\AccountTexts::DISCONNECTED;
    public const ACC_HINT = \Mgd\WordPressMcp\Kit\Account\AccountTexts::HINT;
    public const ACC_NEED_REPORT = \Mgd\WordPressMcp\Kit\Account\AccountTexts::NEED_REPORT;
    public const ACC_OFFLINE = \Mgd\WordPressMcp\Kit\Account\AccountTexts::OFFLINE;
    public const ACC_FAIL = \Mgd\WordPressMcp\Kit\Account\AccountTexts::FAIL;
    public const ACC_VERIFY_FAIL = \Mgd\WordPressMcp\Kit\Account\AccountTexts::VERIFY_FAIL;
    public const ACC_PILL_CONNECTED = \Mgd\WordPressMcp\Kit\Account\AccountTexts::PILL_CONNECTED;
    public const ACC_PILL_OPEN = \Mgd\WordPressMcp\Kit\Account\AccountTexts::PILL_OPEN;
    public const ACC_PILL_NONE = \Mgd\WordPressMcp\Kit\Account\AccountTexts::PILL_NONE;
    public const ACC_NEED_KEY = \Mgd\WordPressMcp\Kit\Account\AccountTexts::NEED_KEY;
    public const ACC_PILL_WAIT = \Mgd\WordPressMcp\Kit\Account\AccountTexts::PILL_WAIT;
    public const ACC_PILL_OFF = \Mgd\WordPressMcp\Kit\Account\AccountTexts::PILL_OFF;
    public const ACC_LEAD_CONNECTED = \Mgd\WordPressMcp\Kit\Account\AccountTexts::LEAD_CONNECTED;
    public const ACC_WAIT = \Mgd\WordPressMcp\Kit\Account\AccountTexts::WAIT;
    // Fenster nach Konto verbinden (Kit 1.27, Wunsch Michael)
    public const ACC_OK_TITLE = 'Erfolgreich verbunden';
    public const ACC_OK_TEXT = 'Diese Website ist jetzt mit deinem Konto verbunden. Updates und deine Lizenzen laufen ab sofort darüber.';
    public const ACC_OK_TEXT_NAME = 'Diese Website ist jetzt mit deinem Konto %s verbunden. Updates und deine Lizenzen laufen ab sofort darüber.';
    public const ACC_OK_BTN = 'Alles klar';
    public const ACC_FAIL_TITLE = 'Nicht verbunden';
    public const ACC_FAIL_TEXT = 'Upsi, da ist was schief gelaufen, versuche es noch einmal.';
    public const ACC_RETRY = 'Noch einmal verbinden';
    public const ACC_CLOSE = 'Schließen';
    public const RETRY = 'Das hat nicht geklappt. Bitte lade die Seite neu und versuche es noch einmal.';
}
