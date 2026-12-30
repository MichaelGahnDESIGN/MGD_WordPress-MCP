<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Support;

// Texte für "Auf Originalzustand zurücksetzen" in Shopware + JTL (Kit 1.35), WordPress hat eigene in OriginalReset
final class ResetTexts
{
    public const TITLE = 'Auf Originalzustand zurücksetzen';
    public const INTRO = 'Wurden Dateien dieses Plugins verändert? Hier holst du die Originaldateien zurück. Danach bekommst du wieder automatische Updates und Support.';
    public const WARN = 'Achtung: Eigene Änderungen an den Programmdateien gehen dabei verloren. Deine Einstellungen und Inhalte bleiben unverändert. Vorher wird eine Sicherung der alten Dateien angelegt. Gibt es schon eine neuere Version, wird gleich diese eingespielt.';
    public const BOX = 'Ich habe verstanden, dass eigene Änderungen an den Programmdateien verloren gehen.';
    public const GO = 'Jetzt zurücksetzen';
    public const RESTORE = 'Sicherung zurückspielen';
    public const BACKUP = 'Es gibt eine Sicherung vom %s Uhr (UTC).';

    public const NO_ORIGINAL = 'Das Original konnte nicht geholt werden. Bitte prüfe, ob theme.michael-gahn.de erreichbar ist. Bei Pro- und privaten Produkten müssen außerdem „Automatische Updates“ eingeschaltet und dieser Shop mit deinem Konto verbunden sein. Es wurde nichts geändert.';
    public const OLDER = 'Das Original beim Update-Dienst ist älter als deine installierte Version. Damit nichts kaputtgeht, wurde nichts geändert.';
    public const NO_FILES = 'Die Programmdateien dürfen hier nicht ersetzt werden (Schreibrechte fehlen oder es ist ein Git-Checkout). Es wurde nichts geändert.';
    public const NO_BACKUP = 'Die Sicherung der alten Dateien war nicht möglich (Speicherplatz, Rechte oder mehr als 100 MB). Deshalb wurde nichts geändert.';
    public const BAD_ZIP = 'Die Prüfung des Originals ist fehlgeschlagen (Prüfsumme oder Inhalt passt nicht). Es wurde nichts geändert.';
    public const NO_RESTORE = 'Es gibt keine Sicherung, die zur installierten Version passt.';
    public const RESTORE_FAILED = 'Das Zurückspielen hat nicht geklappt. Die Sicherung ist noch da.';
    public const RESTORED = 'Die Sicherung wurde zurückgespielt. Die Dateien sind wieder so wie vor dem Zurücksetzen.';
}
