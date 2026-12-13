<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Config;

use Mgd\WordPressMcp\Kit\KitInfo;

// Datei "mgd-config" Schema 1: bauen (Export) und lesen (Import, nur Form, Inhalt prüft der Service)
// Prüfsumme schützt vor Beschädigung, NICHT vor Fälschung. Echtheit prüft immer der Import gegen den Katalog
final class ConfigFile
{
    public const FORMAT = 'mgd-config';
    public const SCHEMA = 1;
    public const MAX_BYTES = 262144;
    public const KEYS = ['format', 'schemaVersion', 'sku', 'platform', 'productVersion', 'kitVersion', 'exportedAt', 'schemaHash', 'revision', 'options', 'checksum'];

    /**
     * @param array<string,mixed> $values aktuelle Werte (id => Wert), auch unbekannte Schlüssel des Plugins
     * @return array{file:array<string,mixed>,skipped:list<string>} skipped = Optionen, die nicht raus durften
     */
    public static function export(OptionCatalog $cat, array $values, string $platform, string $version, string $revision, string $now): array
    {
        $opts = [];
        $skipped = [];
        foreach ($cat->exportable() as $id) {
            $v = array_key_exists($id, $values) ? $values[$id] : $cat->option($id)['default'];
            // Wert sieht nach Geheimnis aus oder passt nicht mehr zum Katalog > nicht mitnehmen
            if (Blocklist::value($v) || OptionCatalog::check($cat->option($id), $v) !== null) {
                $skipped[] = $id;
                continue;
            }
            $opts[$id] = $v;
        }
        $file = [
            'format' => self::FORMAT, 'schemaVersion' => self::SCHEMA, 'sku' => $cat->product, 'platform' => $platform,
            'productVersion' => $version, 'kitVersion' => KitInfo::VERSION, 'exportedAt' => $now,
            'schemaHash' => $cat->hash(), 'revision' => $revision, 'options' => $opts,
        ];
        $file['checksum'] = 'sha256:' . hash('sha256', Canon::json($file));

        return ['file' => $file, 'skipped' => $skipped];
    }

    public static function toJson(array $file): string
    {
        return (string) json_encode($file, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
    }

    /** @return array{file:?array<string,mixed>,error:?string} */
    public static function parse(string $json): array
    {
        if (strlen($json) > self::MAX_BYTES) {
            return ['file' => null, 'error' => 'too_big'];
        }
        $d = StrictJson::decode($json, self::MAX_BYTES);
        if ($d === null || array_is_list($d)) {
            return ['file' => null, 'error' => 'json'];
        }
        // nur bekannte Felder, nix Zusätzliches
        if (array_diff(array_keys($d), self::KEYS) !== [] || array_diff(self::KEYS, array_keys($d)) !== []) {
            return ['file' => null, 'error' => 'fields'];
        }
        if ($d['format'] !== self::FORMAT || $d['schemaVersion'] !== self::SCHEMA) {
            return ['file' => null, 'error' => 'format'];
        }
        foreach (['sku', 'platform', 'productVersion', 'kitVersion', 'exportedAt', 'schemaHash', 'revision', 'checksum'] as $k) {
            if (!is_string($d[$k]) || strlen($d[$k]) > 80) {
                return ['file' => null, 'error' => 'fields'];
            }
        }
        if (!is_array($d['options']) || ($d['options'] !== [] && array_is_list($d['options'])) || count($d['options']) > OptionCatalog::MAX_OPTIONS) {
            return ['file' => null, 'error' => 'fields'];
        }
        $sum = $d;
        unset($sum['checksum']);
        if (!hash_equals('sha256:' . hash('sha256', Canon::json($sum)), $d['checksum'])) {
            return ['file' => null, 'error' => 'checksum'];
        }

        return ['file' => $d, 'error' => null];
    }
}
