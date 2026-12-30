<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Install;

// Lizenzwechsel GPL > MGD in der Update-Datei (Kit 1.37). Oben steht weiter die letzte GPL-Version, die neue steckt im Zusatzblock:
//   "license_change": {"to":"mgd","since":"3.0.0","terms":4,"free":true,"update":{"version":"3.0.1","filename":…,"size":…,"sha256":…,"root_dir":…,"download_url":…,"changelog":…}}
// Alte Kits kennen den Block nicht und bleiben bei der GPL-Version. Ab 1.37 kommt die neue erst nach ausdrücklicher Annahme im Shop
final class LicenseChange
{
    public const FIELD = 'license_change';
    // Fassung 1 bis 3 des MGD-Lizenzvertrags gab es schon (alte Kurzfassung, Website). Gefragt wird erst ab hier
    public const FIRST_TERMS = 4;
    public const VERSION_RE = '/^[0-9]{1,5}\.[0-9]{1,5}\.[0-9]{1,5}$/D';
    // nur diese Felder kommen aus dem Block, Produkt und Schema bleiben von oben
    private const UPDATE_FIELDS = ['version', 'filename', 'size', 'sha256', 'root_dir', 'download_url', 'platform_url', 'changelog', 'notice'];

    /** @return array{since:string,terms:int,free:bool,version:string}|null null = kein (gültiger) Block */
    public static function offer(string $body): ?array
    {
        return self::parse($body)['offer'] ?? null;
    }

    /** Update-Datei mit den Daten der neuen Lizenz-Version, ohne gültigen Block unverändert */
    public static function apply(string $body): string
    {
        $p = self::parse($body);
        if ($p === null) {
            return $body;
        }
        $top = array_diff_key($p['json'], array_flip([...self::UPDATE_FIELDS, self::FIELD]));

        return (string) json_encode($top + array_intersect_key($p['update'], array_flip(self::UPDATE_FIELDS)), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /** @return array{json:array<string,mixed>,update:array<string,mixed>,offer:array{since:string,terms:int,free:bool,version:string}}|null */
    private static function parse(string $body): ?array
    {
        if (!str_contains($body, '"' . self::FIELD . '"')) {
            return null;
        }
        $j = json_decode($body, true, 32);
        $b = is_array($j) ? ($j[self::FIELD] ?? null) : null;
        // nur öffentliche Produkte, private/Pro haben ihren Vertrag beim Kauf
        if (!is_array($b) || ($j['private'] ?? false) !== false || ($b['to'] ?? null) !== 'mgd' || !is_array($b['update'] ?? null)) {
            return null;
        }
        $v = $b['update']['version'] ?? null;
        $since = $b['since'] ?? null;
        $top = $j['version'] ?? null;
        $terms = $b['terms'] ?? null;
        foreach ([$v, $since, $top] as $x) {
            if (!is_string($x) || preg_match(self::VERSION_RE, $x) !== 1) {
                return null;
            }
        }
        if (!is_int($terms) || $terms < self::FIRST_TERMS || version_compare($v, $since, '<') || version_compare($since, $top, '<=')) {
            return null;
        }

        return ['json' => $j, 'update' => $b['update'], 'offer' => ['since' => $since, 'terms' => $terms, 'free' => ($b['free'] ?? false) === true, 'version' => $v]];
    }
}
