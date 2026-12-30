<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\License;

// Von Michael Gahn DESIGN angepasstes Kundenpaket (Kit 1.37): im Plugin-Ordner liegt eine signierte Zusatzliste
// Deren Dateien gelten als Original, alles andere wird normal geprüft. Ohne gültige Signatur oder bei anderer Version zählt die Datei nicht
// Erstellt wird das Paket mit bin/custom-package.php, gleicher Schlüssel wie die normale Liste. Kein Kundenname drin, gesendet wird nichts
final class CustomPackage
{
    public const FILE = '.mgd-custom.json';
    public const TYP = 'custom-checksums';
    public const RESET_WARN = 'Dieses Paket hat Michael Gahn DESIGN für dich angepasst. Beim Zurücksetzen kommt die Standardversion, die Anpassung ist dann weg. Sichere das angepasste Paket vorher.';

    /**
     * @param array<string,string> $keys kid => öffentlicher Schlüssel base64
     * @return array{files:array<string,string>,removed:list<string>,updates:bool}|null
     */
    public static function read(string $dir, array $keys, string $sku, string $version): ?array
    {
        $f = rtrim($dir, '/') . '/' . self::FILE;
        if ($dir === '' || !is_file($f) || is_link($f) || (int) filesize($f) > ChecksumList::MAX_BYTES) {
            return null;
        }
        $p = ChecksumList::open((string) file_get_contents($f), $keys, self::TYP, $sku, $version);
        $removed = $p['removed'] ?? null;
        if ($p === null || !is_array($removed) || count($removed) > ChecksumList::MAX_FILES) {
            return null;
        }
        foreach ($removed as $r) {
            if (!is_string($r) || preg_match(ChecksumList::PATH_RE, $r) !== 1) {
                return null;
            }
        }

        return ['files' => $p['files'], 'removed' => array_values($removed), 'updates' => ($p['updates'] ?? false) === true];
    }

    /**
     * Zusatzliste über die normale Liste legen
     * @param array<string,string> $list
     * @param array{files:array<string,string>,removed:list<string>,updates:bool}|null $custom
     * @return array<string,string>
     */
    public static function apply(array $list, ?array $custom): array
    {
        return $custom === null ? $list : array_merge(array_diff_key($list, array_flip($custom['removed'])), $custom['files']);
    }

    /** true = automatische Updates anhalten, die Standardversion würde die bezahlte Anpassung überschreiben. $keys null = fest eingebaute */
    public static function held(string $dir, string $sku, string $version, ?array $keys = null): bool
    {
        $c = self::read($dir, $keys ?? FreeIntegrity::KEYS, $sku, $version);

        return $c !== null && !$c['updates'];
    }

    /** Zusatz-Warnung fürs Zurücksetzen, '' = normales Paket. Hier reicht, dass die Datei da ist */
    public static function resetWarn(string $dir): string
    {
        return $dir !== '' && is_file(rtrim($dir, '/') . '/' . self::FILE) ? self::RESET_WARN : '';
    }
}
