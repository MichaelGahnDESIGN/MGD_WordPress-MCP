<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\License;

// Signierte Prüfsummen-Liste vom Server prüfen (kit-125-schnittstelle.md Abschnitt 2)
// Umschlag: {payload: base64url(JSON), signatures: [{kid, sig}]}, signiert wird "MTUPD1\n" . typ . "\n" . payload-Bytes
// Öffentliche Schlüssel sind FEST im Plugin (kid => base64), nie vom Server übernommen. Ohne gültige Signatur gilt die Liste als nicht da
final class ChecksumList
{
    public const TYP = 'checksums';
    public const DOMAIN = "MTUPD1\n";
    public const MAX_BYTES = 1048576;
    public const MAX_FILES = 5000;
    public const PATH_RE = '/^(?!\/)(?!.*\.\.)[A-Za-z0-9._\-\/]{1,200}$/D';
    public const SKU_RE = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/D';
    public const VERSION_RE = '/^\d{1,4}\.\d{1,4}\.\d{1,4}$/D';

    /**
     * @param array<string,string> $keys kid => öffentlicher Schlüssel base64
     * @return array<string,string>|null Pfad => sha256 (hex), null = keine gültige Liste
     */
    public static function verify(string $json, array $keys, string $sku, string $version): ?array
    {
        if (!function_exists('sodium_crypto_sign_verify_detached') || strlen($json) > self::MAX_BYTES * 2
            || preg_match(self::SKU_RE, $sku) !== 1 || preg_match(self::VERSION_RE, $version) !== 1) {
            return null;
        }
        $env = json_decode($json, true, 8);
        $payload = is_array($env) ? self::b64url($env['payload'] ?? null) : null;
        if ($payload === null || strlen($payload) > self::MAX_BYTES || !is_array($env['signatures'] ?? null)) {
            return null;
        }
        if (!self::signed($env['signatures'], $payload, $keys)) {
            return null;
        }
        $p = json_decode($payload, true, 8);
        if (!is_array($p) || ($p['typ'] ?? null) !== self::TYP || ($p['sku'] ?? null) !== $sku || ($p['version'] ?? null) !== $version
            || ($p['algo'] ?? null) !== 'sha256' || !is_array($p['files'] ?? null) || count($p['files']) > self::MAX_FILES) {
            return null;
        }
        $files = [];
        foreach ($p['files'] as $path => $hash) {
            if (!is_string($path) || preg_match(self::PATH_RE, $path) !== 1 || !is_string($hash) || preg_match('/^[a-f0-9]{64}$/D', $hash) !== 1) {
                return null;
            }
            $files[$path] = $hash;
        }

        return $files;
    }

    /** @param array<int,mixed> $sigs */
    private static function signed(array $sigs, string $payload, array $keys): bool
    {
        $msg = self::DOMAIN . self::TYP . "\n" . $payload;
        foreach (array_slice($sigs, 0, 4) as $s) {
            $kid = is_array($s) && is_string($s['kid'] ?? null) ? $s['kid'] : '';
            $raw = is_string($keys[$kid] ?? null) ? base64_decode($keys[$kid], true) : false;
            $sig = is_array($s) ? self::b64url($s['sig'] ?? null) : null;
            if (is_string($raw) && strlen($raw) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES && $sig !== null && strlen($sig) === SODIUM_CRYPTO_SIGN_BYTES
                && sodium_crypto_sign_verify_detached($sig, $msg, $raw)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Gesamt-Hash (Manifest-Hash) über alle Programmdateien der Liste. Die Plattform rechnet dasselbe aus ihrer signierten Liste nach.
     * Dateien, die lokal abweichen, tragen "!" statt ihres Hashes. Ohne Abweichung ist das Ergebnis genau der Soll-Hash.
     * Zeilenenden, Sprachdateien, custom*.css/js (Gratis) und Kundenordner sind schon vorher aus $changed herausgefiltert, hier zählen sie nie.
     * @param array<string,string> $files Pfad => sha256 (volle Liste)
     * @param list<string> $changed Pfade, die abweichen (mit Ordner-Präfix wie in der Liste)
     */
    public static function manifest(string $sku, string $version, array $files, array $changed = []): string
    {
        ksort($files, SORT_STRING);
        $bad = array_flip($changed);
        $lines = [];
        foreach ($files as $path => $hash) {
            $path = (string) $path;
            if (basename($path) === '.mgd-license' || str_starts_with($path, 'languages/')) {
                continue;
            }
            $lines[] = $path . "\t" . (isset($bad[$path]) ? '!' : $hash);
        }

        return hash('sha256', "MGDM1\n" . $sku . "\n" . $version . "\n" . implode("\n", $lines));
    }

    /**
     * Soll-Liste gegen die Dateien im Plugin-Ordner (nur lesen, nie löschen oder ändern)
     * @param array<string,string> $files Pfad => sha256
     * @return list<string> Pfade, die fehlen oder anders sind (zusätzliche Dateien zählen nicht)
     */
    public static function changed(string $dir, array $files): array
    {
        $dir = rtrim($dir, '/');
        $bad = [];
        foreach ($files as $path => $hash) {
            // Wasserzeichen und Sprachdateien nie prüfen
            if ($path === '.mgd-license' || str_starts_with($path, 'languages/')) {
                continue;
            }
            $f = $dir . '/' . $path;
            if (!is_file($f) || !(hash_equals($hash, (string) hash_file('sha256', $f)) || self::sameWithoutCr($f, $hash))) {
                $bad[] = $path;
            }
        }
        sort($bad);

        return $bad;
    }

    // Windows-Zeilenenden (FTP im Textmodus, Git autocrlf) sind keine Änderung: bei Textdateien nochmal mit LF vergleichen
    private static function sameWithoutCr(string $file, string $hash): bool
    {
        if (preg_match('/\.(php|js|css|json|txt|md|xml|html|twig|tpl|svg|yml|yaml|sql|po|pot)$/i', $file) !== 1 || (int) filesize($file) > 2097152) {
            return false;
        }
        $raw = (string) file_get_contents($file);

        return str_contains($raw, "\r") && hash_equals($hash, hash('sha256', str_replace("\r\n", "\n", $raw)));
    }

    private static function b64url(mixed $s): ?string
    {
        if (!is_string($s) || $s === '' || preg_match('/^[A-Za-z0-9_-]+$/D', $s) !== 1) {
            return null;
        }
        $raw = base64_decode(strtr($s, '-_', '+/'), true);

        return $raw === false ? null : $raw;
    }
}
