<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Config;

// JSON mit Duplicate-Key-Check, json_decode schluckt doppelte Schlüssel still (letzter gewinnt)
// Eigener kleiner Scanner prüft die Struktur, danach normales json_decode
final class StrictJson
{
    public const MAX_DEPTH = 8;

    /** @return array<mixed>|null null = kaputt, doppelte Schlüssel, zu tief oder keine Map/Liste */
    public static function decode(string $json, int $maxBytes = 262144): ?array
    {
        if ($json === '' || strlen($json) > $maxBytes || !mb_check_encoding($json, 'UTF-8')) {
            return null;
        }
        // BOM weg
        if (str_starts_with($json, "\xEF\xBB\xBF")) {
            $json = substr($json, 3);
        }
        $pos = 0;
        if (!self::value($json, $pos, 0)) {
            return null;
        }
        self::ws($json, $pos);
        if ($pos !== strlen($json)) {
            return null;
        }
        try {
            $d = json_decode($json, true, self::MAX_DEPTH + 2, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return null;
        }

        return is_array($d) ? $d : null;
    }

    private static function ws(string $s, int &$p): void
    {
        $n = strlen($s);
        while ($p < $n && ($s[$p] === ' ' || $s[$p] === "\t" || $s[$p] === "\n" || $s[$p] === "\r")) {
            $p++;
        }
    }

    private static function value(string $s, int &$p, int $depth): bool
    {
        if ($depth > self::MAX_DEPTH) {
            return false;
        }
        self::ws($s, $p);
        $c = $s[$p] ?? '';
        if ($c === '{') {
            return self::object($s, $p, $depth);
        }
        if ($c === '[') {
            return self::list($s, $p, $depth);
        }
        if ($c === '"') {
            return self::string($s, $p) !== null;
        }
        // Zahl oder Wort: bis zum nächsten Trennzeichen, json_decode prüft den Rest
        $start = $p;
        while ($p < strlen($s) && strpos(",}] \t\n\r", $s[$p]) === false) {
            $p++;
        }

        return $p > $start;
    }

    private static function object(string $s, int &$p, int $depth): bool
    {
        $p++;
        $seen = [];
        self::ws($s, $p);
        if (($s[$p] ?? '') === '}') {
            $p++;

            return true;
        }
        while (true) {
            self::ws($s, $p);
            $k = self::string($s, $p);
            if ($k === null || isset($seen[$k])) {
                return false;
            }
            $seen[$k] = true;
            self::ws($s, $p);
            if (($s[$p] ?? '') !== ':') {
                return false;
            }
            $p++;
            if (!self::value($s, $p, $depth + 1)) {
                return false;
            }
            self::ws($s, $p);
            $c = $s[$p] ?? '';
            $p++;
            if ($c === '}') {
                return true;
            }
            if ($c !== ',') {
                return false;
            }
        }
    }

    private static function list(string $s, int &$p, int $depth): bool
    {
        $p++;
        self::ws($s, $p);
        if (($s[$p] ?? '') === ']') {
            $p++;

            return true;
        }
        while (true) {
            if (!self::value($s, $p, $depth + 1)) {
                return false;
            }
            self::ws($s, $p);
            $c = $s[$p] ?? '';
            $p++;
            if ($c === ']') {
                return true;
            }
            if ($c !== ',') {
                return false;
            }
        }
    }

    // Text lesen, Schlüssel werden dekodiert (so zählt "a" und "a" als gleich)
    private static function string(string $s, int &$p): ?string
    {
        if (($s[$p] ?? '') !== '"') {
            return null;
        }
        $start = $p;
        $p++;
        $n = strlen($s);
        while ($p < $n) {
            $c = $s[$p];
            if ($c === '\\') {
                $p += 2;
                continue;
            }
            if ($c === '"') {
                $p++;
                $v = json_decode(substr($s, $start, $p - $start));

                return is_string($v) ? $v : null;
            }
            $p++;
        }

        return null;
    }
}
