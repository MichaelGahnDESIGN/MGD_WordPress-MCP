<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\License;

// Sätze zum Lizenzstatus, nie mit Schlüssel drin
final class LicenseTexts
{
    // Warnung Tagescheck (Kit 1.29): Pro bleibt an, keine Sperre
    public const INTEGRITY_WARN = 'Einige Dateien von %s weichen vom Original ab. Pro bleibt aktiv. Der offizielle Update-Dienst liefert so lange keine Updates. Bitte das Originalpaket neu installieren (deine Einstellungen bleiben erhalten) oder uns melden.';
    public const INTEGRITY_MAIL_SUBJECT = '[%s] %s: Dateien weichen vom Original ab';
    public const INTEGRITY_MAIL_BODY = "Hallo,\n\nder tägliche Check von %s auf %s hat Dateien gefunden, die nicht zum Original-Paket (Version %s) passen:\n\n%s\n\nPro bleibt aktiv, es wurde nichts abgeschaltet und nichts gelöscht. Der offizielle Update-Dienst liefert für diese Installation allerdings keine Updates, solange die Dateien abweichen.\nWenn du die Dateien nicht selbst geändert hast, installiere das Plugin bitte neu (aktuelles Paket aus deinem Kundenkonto). Deine Einstellungen bleiben dabei erhalten.\n\nDiese Nachricht wurde von deiner eigenen Website verschickt. Beim Update-Check meldet das Plugin an Michael Gahn DESIGN nur Domain, Version und einen Gesamt-Hash über die Programmdateien (keine Dateinamen, keine Inhalte, keine Kundendaten), damit der Update-Dienst keine Updates auf veränderte Dateien liefert. Das Plugin läuft in jedem Fall weiter. Abschalten: Schalter „Installation melden“.\n";
    public const FREE_TAIL = ' Das Plugin läuft mit den Free-Funktionen.';

    private const REASONS = [
        'disabled' => 'Für dieses Plugin gibt es noch keine Pro-Lizenz.',
        'no_token' => 'Kein Lizenzschlüssel eingetragen.' . self::FREE_TAIL,
        'unreachable' => 'Lizenz konnte seit 7 Tagen nicht geprüft werden. Das Plugin läuft mit den Free-Funktionen weiter.',
        'domain_limit' => 'Mit diesem Lizenzschlüssel sind schon zu viele Domains verbunden.' . self::FREE_TAIL,
        'domain_taken' => 'Diese Domain gehört zu einer anderen Lizenz.' . self::FREE_TAIL,
        'files_changed' => 'Dateien wurden verändert, bitte das Pro-Paket neu installieren.' . self::FREE_TAIL,
        'token_expired' => 'Dein Lizenzschlüssel ist abgelaufen.' . self::FREE_TAIL,
        'token_revoked' => 'Dein Lizenzschlüssel wurde widerrufen oder gekündigt.' . self::FREE_TAIL,
        'domain_mismatch' => 'Dieser Lizenzschlüssel gilt nicht für diese Domain.' . self::FREE_TAIL,
        'signature_invalid' => 'Der Lizenzschlüssel ist nicht gültig. Bitte kopiere ihn vollständig aus deinem Kundenkonto.',
        'token_malformed' => 'Der Lizenzschlüssel ist nicht gültig. Bitte kopiere ihn vollständig aus deinem Kundenkonto.',
        'unknown_tier' => 'Die Lizenz gehört zu keiner bekannten Stufe.' . self::FREE_TAIL,
    ];

    /** @param array{valid:bool,tier:string,reason:string,source:string} $s */
    public static function status(array $s): string
    {
        if ($s['valid'] && $s['tier'] !== 'free') {
            return $s['source'] === 'grace'
                ? 'Pro ist aktiv. Der Lizenzserver ist gerade nicht erreichbar, es gilt der zuletzt geprüfte Stand.'
                : 'Pro ist aktiv. Dein Lizenzschlüssel ist gültig.';
        }
        if ($s['valid']) {
            return 'Dein Lizenzschlüssel ist gültig, gehört aber zur Free-Stufe.' . self::FREE_TAIL;
        }

        return self::REASONS[$s['reason']] ?? 'Der Lizenzschlüssel ist nicht gültig.' . self::FREE_TAIL;
    }
}
