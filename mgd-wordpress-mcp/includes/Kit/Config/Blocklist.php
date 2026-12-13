<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Config;

// Feste Sperrliste: was NIE in eine Konfig-Datei darf, egal was im Katalog steht
// Gilt für Option-IDs (beim Katalog laden) UND für Werte (beim Export)
final class Blocklist
{
    // Namensteile, die auf Geheimnisse oder Kundendaten zeigen
    private const ID_PARTS = [
        'license', 'lizenz', 'token', 'secret', 'password', 'passwort', 'passwd', 'apikey', 'api_key', 'api-key',
        'private', 'credential', 'auth_', '_auth', 'authorization', 'bearer', 'webhook', 'salt', 'signature', 'domain', 'host', 'email', 'e_mail', 'mail',
        'phone', 'telefon', 'address', 'adresse', 'customer', 'kunde', 'iban', 'smtp', 'dsn', 'nonce', 'cookie', 'session',
    ];

    public static function id(string $id): bool
    {
        $l = strtolower($id);
        foreach (self::ID_PARTS as $p) {
            if (str_contains($l, $p)) {
                return true;
            }
        }

        return false;
    }

    // Werte, die wie Geheimnis oder Personendaten aussehen, werden nie exportiert
    public static function value(mixed $v): bool
    {
        if (!is_string($v)) {
            return false;
        }

        return preg_match('/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/', $v) === 1
            || preg_match('/(?<![A-Fa-f0-9])[A-Fa-f0-9]{32,}(?![A-Fa-f0-9])/', $v) === 1
            || preg_match('/\b(?:sk|pk|rk|whsec|ghp|gho|xox[abp])[_-][A-Za-z0-9_-]{12,}/', $v) === 1
            || preg_match('/\bBearer\s+\S{8,}/i', $v) === 1
            || preg_match('#://[^/\s:@]+:[^/\s@]+@#', $v) === 1
            || preg_match('/\b[A-Z]{2}\d{2}(?:\s?[A-Z0-9]{4}){3,7}\b/', $v) === 1
            || preg_match('/-----BEGIN [A-Z ]*KEY-----/', $v) === 1;
    }
}
