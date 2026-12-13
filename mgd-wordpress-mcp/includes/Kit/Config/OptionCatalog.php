<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Config;

// Optionskatalog eines Produkts (config/optionen.json im Plugin). Das Plugin nutzt ihn auch selbst zum Bereinigen,
// Export/Import ist nur ein weiterer Leser. Themes liefern denselben Aufbau aus ihrem options.json
// Aufbau: {"schema":1,"product":"...","options":[{"id","type","default","exportable","sensitive","pro","min","max","maxLength","enum","requires"}], "contrast":[{"fg","bg","min"}]}
final class OptionCatalog
{
    public const ID_RE = '/^[a-z][a-z0-9_]{0,63}$/D';
    // set = Liste aus festen Werten (Reihenfolge zählt), z. B. Netzwerke
    public const TYPES = ['bool', 'int', 'float', 'string', 'enum', 'set', 'color'];
    // 700 wegen Infobanner (25 Banner x 22 Felder)
    public const MAX_OPTIONS = 700;
    public const COLOR_RE = '/^#(?:[0-9A-Fa-f]{3}|[0-9A-Fa-f]{6})$/D';

    /** @param array<string,array<string,mixed>> $options id => Definition */
    private function __construct(
        public readonly string $product,
        private readonly array $options,
        private readonly array $contrast
    ) {
    }

    /** @param array<mixed> $d schon geparster options-Block, null = Katalog kaputt */
    public static function fromArray(array $d): ?self
    {
        $product = $d['product'] ?? null;
        if (($d['schema'] ?? null) !== 1 || !is_string($product) || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $product) !== 1
            || !is_array($d['options'] ?? null) || count($d['options']) > self::MAX_OPTIONS) {
            return null;
        }
        $out = [];
        foreach ($d['options'] as $o) {
            $def = is_array($o) ? self::definition($o) : null;
            if ($def === null || isset($out[$def['id']])) {
                return null;
            }
            $out[$def['id']] = $def;
        }
        $contrast = [];
        foreach (is_array($d['contrast'] ?? null) ? $d['contrast'] : [] as $c) {
            if (!is_array($c) || !isset($out[$c['fg'] ?? ''], $out[$c['bg'] ?? '']) || $out[$c['fg']]['type'] !== 'color' || $out[$c['bg']]['type'] !== 'color'
                || !is_numeric($c['min'] ?? null) || $c['min'] < 1 || $c['min'] > 21) {
                return null;
            }
            $contrast[] = ['fg' => $c['fg'], 'bg' => $c['bg'], 'min' => (float) $c['min']];
        }
        foreach ($out as $def) {
            // Abhängigkeit muss auf eine andere, vorhandene Option zeigen
            if ($def['requires'] !== null && (!isset($out[$def['requires']['opt']]) || $def['requires']['opt'] === $def['id'])) {
                return null;
            }
        }

        return new self($product, $out, $contrast);
    }

    public static function fromJson(string $json): ?self
    {
        $d = StrictJson::decode($json, 524288);

        return $d === null ? null : self::fromArray($d);
    }

    /**
     * @param array<mixed> $o
     * @return array<string,mixed>|null
     */
    private static function definition(array $o): ?array
    {
        $id = $o['id'] ?? null;
        $type = $o['type'] ?? null;
        if (!is_string($id) || preg_match(self::ID_RE, $id) !== 1 || !is_string($type) || !in_array($type, self::TYPES, true)) {
            return null;
        }
        $exportable = ($o['exportable'] ?? false) === true;
        $sensitive = ($o['sensitive'] ?? false) === true;
        // Sperrliste gilt auch für Optionen, die nicht exportiert werden: so landet nie versehentlich etwas Heikles im Katalog
        if ($exportable && (Blocklist::id($id) || $sensitive)) {
            return null;
        }
        $enum = null;
        if ($type === 'enum' || $type === 'set') {
            $enum = $o['enum'] ?? null;
            if (!is_array($enum) || $enum === [] || count($enum) > 100) {
                return null;
            }
            foreach ($enum as $v) {
                if (!is_string($v) || $v === '' || strlen($v) > 80) {
                    return null;
                }
            }
            $enum = array_values($enum);
        }
        $def = [
            'id' => $id, 'type' => $type, 'default' => $o['default'] ?? null, 'exportable' => $exportable, 'sensitive' => $sensitive,
            'pro' => isset($o['pro']) && is_string($o['pro']) && preg_match('/^[a-z0-9]+(?:[-:][a-z0-9]+)*$/D', $o['pro']) === 1 ? $o['pro'] : null,
            'min' => is_numeric($o['min'] ?? null) ? $o['min'] + 0 : null, 'max' => is_numeric($o['max'] ?? null) ? $o['max'] + 0 : null,
            'maxLength' => is_int($o['maxLength'] ?? null) ? min(8000, max(1, $o['maxLength'])) : 200, 'enum' => $enum, 'requires' => null,
        ];
        if (array_key_exists('pro', $o) && $def['pro'] === null) {
            return null;
        }
        if (isset($o['requires'])) {
            $r = $o['requires'];
            if (!is_array($r) || !is_string($r['opt'] ?? null) || !array_key_exists('eq', $r) || !is_scalar($r['eq'])) {
                return null;
            }
            $def['requires'] = ['opt' => $r['opt'], 'eq' => $r['eq']];
        }
        // Standardwert muss selbst gültig sein
        if (self::check($def, $def['default']) !== null) {
            return null;
        }

        return $def;
    }

    /** @return list<string> */
    public function ids(): array
    {
        return array_keys($this->options);
    }

    /** @return array<string,mixed>|null */
    public function option(string $id): ?array
    {
        return $this->options[$id] ?? null;
    }

    /** @return list<array{fg:string,bg:string,min:float}> */
    public function contrast(): array
    {
        return $this->contrast;
    }

    /** @return list<string> nur was ausdrücklich exportiert werden darf */
    public function exportable(): array
    {
        return array_keys(array_filter($this->options, static fn (array $d): bool => $d['exportable'] && !$d['sensitive'] && !Blocklist::id($d['id'])));
    }

    /** Hash über den Katalog (Typen, Grenzen, Reihenfolge egal), zeigt ob zwei Stände zusammenpassen */
    public function hash(): string
    {
        $o = $this->options;
        ksort($o, SORT_STRING);

        return hash('sha256', Canon::json(['product' => $this->product, 'options' => array_values($o), 'contrast' => $this->contrast]));
    }

    /** Wert gegen Definition, null = ok, sonst Fehlercode */
    public static function check(array $def, mixed $v): ?string
    {
        switch ($def['type']) {
            case 'bool':
                return is_bool($v) ? null : 'type';
            case 'int':
                if (!is_int($v)) {
                    return 'type';
                }

                return self::range($def, $v);
            case 'float':
                if (!is_int($v) && !is_float($v)) {
                    return 'type';
                }

                return is_finite((float) $v) ? self::range($def, $v) : 'type';
            case 'enum':
                return is_string($v) && in_array($v, $def['enum'], true) ? null : 'enum';
            case 'set':
                if (!is_array($v) || !array_is_list($v) || count($v) > count($def['enum']) || count($v) !== count(array_unique($v, SORT_REGULAR))) {
                    return 'type';
                }
                foreach ($v as $x) {
                    if (!is_string($x) || !in_array($x, $def['enum'], true)) {
                        return 'enum';
                    }
                }

                return null;
            case 'color':
                return is_string($v) && preg_match(self::COLOR_RE, $v) === 1 ? null : 'color';
            default:
                if (!is_string($v)) {
                    return 'type';
                }
                if (mb_strlen($v) > $def['maxLength']) {
                    return 'length';
                }

                // keine Steuerzeichen außer Zeilenumbruch und Tab
                return preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $v) === 1 ? 'type' : null;
        }
    }

    private static function range(array $def, int|float $v): ?string
    {
        if (($def['min'] !== null && $v < $def['min']) || ($def['max'] !== null && $v > $def['max'])) {
            return 'range';
        }

        return null;
    }
}
