<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\License;

// ZIP mit Wasserzeichen (Kit 1.34): Der Dienst packt .mgd-license dazu, damit ändert sich die Prüfsumme des ZIPs.
// Darum bindet er per Signatur "Original-Prüfsumme (aus der öffentlichen Update-Datei) + Prüfsumme des markierten ZIPs" aneinander.
// Der Schlüssel ist fest im Plugin (FreeIntegrity::KEYS), nie vom Server übernommen. Ohne gültige Signatur wird nichts installiert
final class MarkedZip
{
    /**
     * @param array<string,mixed> $h Antwort-Kopfzeilen (klein geschrieben): x-mgd-mark-sig, x-mgd-original-sha256, x-checksum-sha256
     * @param array<string,string> $keys kid => öffentlicher Schlüssel base64
     */
    public static function verify(string $path, string $product, string $version, string $expectedOrig, array $h, ?array $keys = null): bool
    {
        $keys ??= FreeIntegrity::KEYS;
        $sig = self::b64url($h['x-mgd-mark-sig'] ?? null);
        $orig = strtolower((string) ($h['x-mgd-original-sha256'] ?? ''));
        $marked = strtolower((string) ($h['x-checksum-sha256'] ?? ''));
        if (!function_exists('sodium_crypto_sign_verify_detached') || $sig === null || !is_file($path)
            || preg_match('/^[a-f0-9]{64}$/D', $orig) !== 1 || preg_match('/^[a-f0-9]{64}$/D', $marked) !== 1
            || !hash_equals($expectedOrig, $orig) || !hash_equals($marked, (string) hash_file('sha256', $path))) {
            return false;
        }
        $msg = "MTUPD1\nzip-mark\n" . $product . "\n" . $version . "\n" . $orig . "\n" . $marked;
        foreach ($keys as $k) {
            $raw = base64_decode($k, true);
            if ($raw !== false && strlen($raw) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES && sodium_crypto_sign_verify_detached($sig, $msg, $raw)) {
                return true;
            }
        }

        return false;
    }

    private static function b64url(mixed $s): ?string
    {
        if (!is_string($s) || $s === '' || strlen($s) > 200) {
            return null;
        }
        $raw = base64_decode(strtr($s, '-_', '+/'), true);

        return $raw === false ? null : $raw;
    }
}
