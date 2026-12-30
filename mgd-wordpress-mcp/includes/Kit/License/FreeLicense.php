<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\License;

use Mgd\WordPressMcp\Kit\Install\InstallClient;

// Free-Lizenz = Installations-Zustand vom Install-Client (install_id, key, last_ping, Schalter)
// Hier nur lesen + verdecken. Der volle Schlüssel kommt NUR über key() und nur auf ausdrückliche Anfrage (Ajax/API)
final class FreeLicense
{
    public const KEY_RE = '/^[A-Za-z0-9_-]{20,100}$/D';
    public const ID_RE = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/D';
    public const PRODUCT_RE = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/D';
    // so lange bleibt ein angezeigter Schlüssel sichtbar
    public const SHOW_SECONDS = 30;
    // sichtbar bleiben nur die letzten Zeichen
    public const TAIL = 6;

    /**
     * @param array<string,mixed> $st Zustand vom Install-Client
     * @return array{product:string,name:string,domain:string,installId:string,lastPing:int,state:string,mask:string}
     *         state: ready (Schlüssel da) | wait (automatische Updates an, noch kein Schlüssel) | off (Schalter aus)
     */
    public static function describe(array $st, string $product, string $name, string $domain): array
    {
        $key = self::validKey($st);
        $off = !InstallClient::on($st);
        $id = is_string($st['install_id'] ?? null) && preg_match(self::ID_RE, $st['install_id']) === 1 ? $st['install_id'] : '';
        $ping = $st['last_ping'] ?? 0;
        $state = $off ? 'off' : ($key !== '' ? 'ready' : 'wait');

        return [
            'product' => $product,
            'name' => $name,
            'domain' => $domain,
            'installId' => $off ? '' : $id,
            'lastPing' => !$off && is_int($ping) && $ping > 0 ? $ping : 0,
            'state' => $state,
            'mask' => $state === 'ready' ? self::mask($key) : '',
        ];
    }

    /** nur die letzten Zeichen, der Rest als Punkte */
    public static function mask(string $key): string
    {
        return '••••••' . substr($key, -self::TAIL);
    }

    /** voller Schlüssel, '' = keiner (Schalter aus, nie angemeldet, kaputt). Nur für ausdrückliche Anfrage */
    public static function key(array $st): string
    {
        return InstallClient::on($st) ? self::validKey($st) : '';
    }

    private static function validKey(array $st): string
    {
        $k = $st['key'] ?? null;

        return is_string($k) && preg_match(self::KEY_RE, $k) === 1 ? $k : '';
    }
}
