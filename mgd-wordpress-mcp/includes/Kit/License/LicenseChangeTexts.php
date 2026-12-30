<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\License;

// Texte zur neuen MGD-Lizenz, wörtlich aus den geprüften Lizenztexten (plugin-texte Nr. 3). Nicht umformulieren
final class LicenseChangeTexts
{
    public const URL = 'https://theme.michael-gahn.de/lizenzvertrag/%d';
    public const TITLE = 'Neue Lizenz ab Version %s';
    public const TITLE_INSTALLED = 'Lizenz für Version %s';
    public const GPL = 'Deine installierte Version steht unter der GPL. Diese Rechte behältst du dauerhaft.';
    public const OLD = 'Für deine installierte Version gilt weiter die Lizenz, die ihr beiliegt.';
    public const MGD = 'Version %s steht unter dem MGD-Lizenzvertrag, Fassung %d, und ist nur für Geschäftskunden.';
    public const FREE = 'Du darfst sie kostenlos nutzen und unverändert kostenlos weitergeben.';
    public const RULES = 'Nicht erlaubt sind Änderungen am Programmcode (Ausnahme: nötige Fehlerbehebung), der Verkauf und das Entfernen von Hinweisen auf Michael Gahn DESIGN. Automatische Updates und Support gibt es nur mit Konto.';
    public const BACKUP = 'Hast du den Code selbst geändert, sichere ihn vorher. Das Update überschreibt deine Änderungen.';
    public const INSTALLED = 'Möchtest du den Vertrag nicht annehmen, deinstalliere diese Version. Hattest du vorher eine ältere Version, gilt für sie weiter deren Lizenz, und du kannst sie wieder einspielen.';
    public const BOX = 'Ich handle als Geschäftskunde, nicht als Verbraucher, und nehme den MGD-Lizenzvertrag an.';
    public const READ = 'Lizenzvertrag lesen';
    public const ACCEPT_UPDATE = 'Annehmen und aktualisieren';
    public const ACCEPT = 'Annehmen';
    public const KEEP = 'Bei der GPL-Version bleiben';
    public const KEEP_OLD = 'Bei der bisherigen Version bleiben';
    public const ACCEPTED = 'Danke, du hast den MGD-Lizenzvertrag angenommen.';
    public const ACCEPTED_MANUAL = 'Danke, du hast den MGD-Lizenzvertrag angenommen. Automatische Updates laufen hier gerade nicht. Klicke auf „Jetzt prüfen“, dann kannst du die neue Version herunterladen und selbst einspielen.';
    public const DECLINED = 'Alles klar, es bleibt bei deiner Version. Neue Versionen erscheinen unter dem MGD-Lizenzvertrag. Du kannst dich jederzeit umentscheiden.';
    public const NOT_YET = 'Bitte setze zuerst den Haken.';
    public const NOTICE = '%s: Für die installierte Version gilt der MGD-Lizenzvertrag. Bitte bestätige ihn.';
    public const NOTICE_LINK = 'Jetzt ansehen';
}
