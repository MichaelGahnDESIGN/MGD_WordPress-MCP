<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Install;

// Kleine Ablage: das Kit trägt pro Produkt ein, wie der lokale Befund der Datei-Prüfung zu holen ist.
// Der Befund bleibt im Shop. Der InstallClient fragt nur "verändert ja/nein" und bietet dann keine automatischen Updates an, gesendet wird davon nichts
final class LocalCheck
{
    /** @var array<string,\Closure(string):?array{state:string}> */
    private static array $providers = [];
    /** @var array<string,\Closure(string):bool> */
    private static array $custom = [];

    /**
     * @param \Closure(string):?array{state:string} $provider fn(Version)
     * @param (\Closure(string):bool)|null $custom fn(Version): von uns angepasstes Paket, für das keine automatischen Updates vereinbart sind
     */
    public static function provide(string $product, \Closure $provider, ?\Closure $custom = null): void
    {
        self::$providers[$product] = $provider;
        if ($custom !== null) {
            self::$custom[$product] = $custom;
        }
    }

    /** nur Tests */
    public static function reset(): void
    {
        self::$providers = [];
        self::$custom = [];
    }

    /** true = bestätigt verändert. Kein Befund oder Fehler = false */
    public static function changed(string $product, string $version): bool
    {
        try {
            $r = isset(self::$providers[$product]) ? (self::$providers[$product])($version) : null;

            return ($r['state'] ?? null) === 'changed';
        } catch (\Throwable) {
            return false;
        }
    }

    /** true = angepasstes Kundenpaket, ein Standard-Update würde die Anpassung überschreiben */
    public static function custom(string $product, string $version): bool
    {
        try {
            return isset(self::$custom[$product]) && (self::$custom[$product])($version);
        } catch (\Throwable) {
            return false;
        }
    }
}
