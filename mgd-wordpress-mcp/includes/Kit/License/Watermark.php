<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\License;

// Wasserzeichen .mgd-license im Pro-Paket lesen (nur für die Anzeige "Paket gehört zu Download …1234")
// Es wird nie weggeschickt und enthält keine Firma oder E-Mail
final class Watermark
{
    public const FILE = '.mgd-license';

    /** @return array{hint:string,sku:string,version:string,issued_at:int}|null */
    public static function read(string $dir): ?array
    {
        $f = rtrim($dir, '/') . '/' . self::FILE;
        if (!is_file($f) || (int) filesize($f) > 4096) {
            return null;
        }
        $j = json_decode((string) file_get_contents($f), true, 4);
        // Kit 1.34: zufällige Download-ID (dl, 16 Hex). Ältere Pakete: Lizenz-ID (lid, 32 Hex)
        $id = is_array($j) ? ($j['dl'] ?? $j['lid'] ?? null) : null;
        if (!is_string($id) || preg_match('/^(?:[a-f0-9]{16}|[a-f0-9]{32})$/D', $id) !== 1) {
            return null;
        }
        $sku = is_string($j['sku'] ?? null) && preg_match(ChecksumList::SKU_RE, $j['sku']) === 1 ? $j['sku'] : '';
        $ver = is_string($j['version'] ?? null) && preg_match(ChecksumList::VERSION_RE, $j['version']) === 1 ? $j['version'] : '';

        return ['hint' => '…' . substr($id, -4), 'sku' => $sku, 'version' => $ver, 'issued_at' => is_int($j['issued_at'] ?? null) ? $j['issued_at'] : 0];
    }
}
