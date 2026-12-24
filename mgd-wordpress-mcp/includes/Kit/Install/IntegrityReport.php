<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Install;

// Kleine Ablage: das Kit trägt pro Produkt ein, wie der Befund vom Manipulationsschutz zu holen ist.
// Der InstallClient schickt dann beim Update-Check NUR einen Gesamt-Hash über die Programmdateien mit (keine Dateinamen, keine Inhalte, keine Kundendaten)
// Nichts eingetragen oder Fehler = es wird nichts mitgeschickt und alles läuft wie vorher
final class IntegrityReport
{
    /** @var array<string,\Closure(string):?array{manifest:string}> */
    private static array $providers = [];

    /** @param \Closure(string):?array{manifest:string} $provider fn(Version) */
    public static function provide(string $product, \Closure $provider): void
    {
        self::$providers[$product] = $provider;
    }

    /** nur Tests */
    public static function reset(): void
    {
        self::$providers = [];
    }

    /**
     * Kopfzeilen für den Update-Check: nur der Gesamt-Hash (64 Hex), keine Dateinamen
     * @return array<string,string>
     */
    public static function headers(string $product, string $version): array
    {
        try {
            $r = (self::$providers[$product] ?? null) === null ? null : (self::$providers[$product])($version);
            $hash = is_array($r) ? ($r['manifest'] ?? null) : null;

            return is_string($hash) && preg_match('/^[a-f0-9]{64}$/D', $hash) === 1 ? ['X-MGD-Manifest' => $hash] : [];
        } catch (\Throwable) {
            return [];
        }
    }
}
