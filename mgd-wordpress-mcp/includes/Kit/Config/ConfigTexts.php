<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Config;

// Texte Konfiguration (Export, Import, Snapshots), einfach geschrieben
final class ConfigTexts
{
    public const MENU = 'Konfiguration';
    public const INTRO = 'Hier sicherst du die Einstellungen deiner MGD-Plugins in eine Datei und holst sie wieder zurück. Lizenzschlüssel, Zugangsdaten und Kundendaten sind nie in der Datei.';
    public const NONE = 'Noch kein Plugin hat die Konfigurations-Sicherung eingeschaltet.';
    public const EXPORT = 'Exportieren';
    public const EXPORT_HINT = 'Lädt eine Datei mit deinen Einstellungen herunter.';
    public const IMPORT = 'Importieren';
    public const IMPORT_HINT = 'Wähle eine Konfigurations-Datei (.json). Du siehst zuerst, was sich ändern würde, und kannst jede Änderung einzeln annehmen.';
    public const IMPORT_FILE = 'Konfigurations-Datei';
    public const IMPORT_CHECK = 'Datei prüfen';
    public const SNAPSHOTS = 'Snapshots';
    public const SNAPSHOTS_HINT = 'Vor jeder Übernahme legt das Plugin automatisch einen Stand an (die letzten 10). Damit geht es mit einem Klick zurück.';
    public const SNAPSHOTS_NONE = 'Noch keine Snapshots.';
    public const RESTORE = 'Wiederherstellen';
    public const PREVIEW = 'Das würde sich ändern';
    public const COL_OPTION = 'Einstellung';
    public const COL_OLD = 'Jetzt';
    public const COL_NEW = 'Neu';
    public const COL_TAKE = 'Übernehmen';
    public const APPLY = 'Auswahl übernehmen';
    public const CANCEL = 'Abbrechen';
    public const NO_CHANGES = 'Die Datei enthält nichts Neues. Alle Werte sind schon so gesetzt.';
    public const LOCKED = 'Diese Einstellungen brauchen Pro und werden nicht übernommen: %s';
    public const OTHER_SCHEMA = 'Die Datei stammt von einer anderen Plugin-Version. Alle Einstellungen sind bekannt, du kannst sie trotzdem prüfen.';
    public const SKIPPED = 'Nicht in der Datei, weil sie wie ein Geheimnis oder eine Adresse aussehen: %s';
    public const GLOBAL_HINT = 'Gilt für die Werte unter „Alle Verkaufskanäle“. Abweichungen einzelner Verkaufskanäle bleiben unverändert.';
    public const RELOAD = 'Lade die Seite neu, bevor du in einem anderen Reiter etwas speicherst.';
    public const BOOL_ON = 'an';
    public const BOOL_OFF = 'aus';
    public const EMPTY = '(leer)';

    // Rückmeldungen (Code => Text), Wörter beachten: Fehler wird rot, gespeichert wird grün
    public const MSG = [
        'applied' => 'Die Auswahl ist gespeichert. Der alte Stand liegt als Snapshot bereit.',
        'restored' => 'Der Snapshot ist wiederhergestellt.',
        'cancelled' => 'Import abgebrochen, nichts wurde geändert.',
        'nonce' => 'Bitte lade die Seite neu und versuche es noch einmal.',
        'cap' => 'Dafür fehlt dir das Recht.',
        'nofile' => 'Fehler: Es wurde keine Datei gewählt oder der Upload hat nicht geklappt.',
        'too_big' => 'Fehler: Die Datei ist zu groß.',
        'json' => 'Fehler: Das ist keine gültige Konfigurations-Datei.',
        'fields' => 'Fehler: In der Datei stehen Angaben, die es nicht geben darf.',
        'format' => 'Fehler: Das Format der Datei wird nicht unterstützt.',
        'checksum' => 'Fehler: Die Datei ist beschädigt oder wurde verändert.',
        'product' => 'Fehler: Die Datei gehört zu einem anderen Plugin.',
        'unknown' => 'Fehler: Die Datei enthält Einstellungen, die dieses Plugin nicht kennt. Es wurde nichts geändert.',
        'type' => 'Fehler: Ein Wert hat den falschen Typ. Es wurde nichts geändert.',
        'enum' => 'Fehler: Ein Wert ist nicht erlaubt. Es wurde nichts geändert.',
        'range' => 'Fehler: Ein Wert liegt außerhalb der Grenzen. Es wurde nichts geändert.',
        'length' => 'Fehler: Ein Text ist zu lang. Es wurde nichts geändert.',
        'color' => 'Fehler: Eine Farbe ist ungültig. Es wurde nichts geändert.',
        'value' => 'Fehler: Ein Wert sieht nach Geheimnis oder Adresse aus. Es wurde nichts geändert.',
        'requires' => 'Fehler: Eine Einstellung braucht eine andere, die nicht passt. Es wurde nichts geändert.',
        'contrast' => 'Fehler: Die Farben haben zu wenig Kontrast. Es wurde nichts geändert.',
        'stale_revision' => 'Die Einstellungen haben sich inzwischen geändert. Bitte prüfe die Datei noch einmal.',
        'nothing' => 'Du hast nichts zum Übernehmen gewählt.',
        'not_approved' => 'Fehler: Die Auswahl passt nicht zur Vorschau. Bitte prüfe die Datei noch einmal.',
        'expired' => 'Die Vorschau ist abgelaufen. Bitte lade die Datei noch einmal hoch.',
        'save' => 'Fehler: Speichern hat nicht geklappt. Es wurde nichts geändert.',
        'rejected' => 'Fehler: Das Plugin hat die Werte abgelehnt. Es wurde nichts geändert.',
        'snapshot' => 'Fehler: Der Snapshot konnte nicht angelegt werden. Es wurde nichts geändert.',
        'invalid' => 'Fehler: Die Werte sind nicht gültig. Es wurde nichts geändert.',
        'unknown_snapshot' => 'Fehler: Diesen Snapshot gibt es nicht mehr.',
    ];

    public static function message(string $code): string
    {
        return self::MSG[$code] ?? '';
    }
}
