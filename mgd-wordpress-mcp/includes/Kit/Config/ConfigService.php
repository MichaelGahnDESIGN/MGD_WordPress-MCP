<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Config;

// Kern von Export, Import, Snapshots. Plattform-unabhängig, nur Katalog + Speicher + zwei Closures
// Alles oder nichts: ein ungültiges Feld stoppt den ganzen Import. Pro-Optionen ohne Recht werden nie geschrieben
final class ConfigService implements ConfigAdapter
{
    public const MAX_SNAPSHOTS = 10;

    /**
     * @param ?\Closure $allows fn(string $berechtigung): bool, null = nichts erlaubt (Free)
     * @param ?\Closure $sanitize fn(array $werte): ?array, Bereinigung des Plugins, null zurück = abgelehnt
     * @param ?\Closure $clock fn(): string ISO-Zeit
     */
    public function __construct(
        private readonly OptionCatalog $catalog,
        private readonly ConfigStore $store,
        private readonly ?\Closure $allows = null,
        private readonly ?\Closure $sanitize = null,
        private readonly ?\Closure $clock = null
    ) {
    }

    /** config/optionen.json laden, null = fehlt, kaputt oder falsches Produkt */
    public static function catalogFrom(string $file, string $product): ?OptionCatalog
    {
        if (!is_file($file) || is_link($file) || filesize($file) > 524288) {
            return null;
        }
        $cat = OptionCatalog::fromJson((string) file_get_contents($file));

        return $cat !== null && $cat->product === $product ? $cat : null;
    }

    public function catalog(): OptionCatalog
    {
        return $this->catalog;
    }

    // ---- lesen ----

    /** Werte aller Katalog-Optionen (mit Standard), nur intern, nach außen geht nur importable() */
    private function all(): array
    {
        $stored = $this->store->values();
        $out = [];
        foreach ($this->catalog->ids() as $id) {
            $def = $this->catalog->option($id);
            $out[$id] = array_key_exists($id, $stored) && OptionCatalog::check($def, $stored[$id]) === null ? $stored[$id] : $def['default'];
        }

        return $out;
    }

    private function revisionOf(array $all): string
    {
        return hash('sha256', Canon::json($all));
    }

    /** Optionen, die überhaupt raus und rein dürfen */
    private function allowedIds(): array
    {
        return $this->catalog->exportable();
    }

    public function readCurrent(): array
    {
        $all = $this->all();

        return ['revision' => $this->revisionOf($all), 'values' => array_intersect_key($all, array_flip($this->allowedIds()))];
    }

    /** @return array{file:array<string,mixed>,skipped:list<string>} */
    public function export(string $platform, string $version): array
    {
        $cur = $this->readCurrent();

        return ConfigFile::export($this->catalog, $cur['values'], $platform, $version, $cur['revision'], $this->now());
    }

    // ---- prüfen ----

    public function preview(array $patch, string $revision): array
    {
        $all = $this->all();
        $rev = $this->revisionOf($all);
        $res = ['ok' => false, 'revision' => $rev, 'changes' => [], 'errors' => [], 'locked' => []];
        if ($revision !== '' && !hash_equals($rev, $revision)) {
            $res['errors'][] = ['id' => '', 'code' => 'stale_revision'];

            return $res;
        }
        $allowed = array_flip($this->allowedIds());
        $merged = $all;
        $changes = [];
        foreach ($patch as $id => $v) {
            $id = (string) $id;
            if (!isset($allowed[$id])) {
                // unbekannt oder gesperrt: nie still ignorieren
                $res['errors'][] = ['id' => $id, 'code' => 'unknown'];
                continue;
            }
            $def = $this->catalog->option($id);
            $err = OptionCatalog::check($def, $v);
            if ($err !== null || Blocklist::value($v)) {
                $res['errors'][] = ['id' => $id, 'code' => $err ?? 'value'];
                continue;
            }
            if ($def['pro'] !== null && !$this->may($def['pro'])) {
                $res['locked'][] = $id;
                continue;
            }
            if ($all[$id] !== $v) {
                $changes[$id] = ['id' => $id, 'old' => $all[$id], 'new' => $v];
                $merged[$id] = $v;
            }
        }
        foreach (array_keys($changes) as $id) {
            $def = $this->catalog->option($id);
            $r = $def['requires'];
            if ($r !== null && ($merged[$r['opt']] ?? null) !== $r['eq']) {
                $res['errors'][] = ['id' => $id, 'code' => 'requires'];
            }
        }
        foreach ($this->catalog->contrast() as $c) {
            if ((isset($changes[$c['fg']]) || isset($changes[$c['bg']])) && self::ratio((string) $merged[$c['fg']], (string) $merged[$c['bg']]) < $c['min']) {
                $res['errors'][] = ['id' => $c['fg'], 'code' => 'contrast'];
            }
        }
        $res['changes'] = array_values($changes);
        $res['ok'] = $res['errors'] === [];

        return $res;
    }

    /** Datei lesen und gegen den Katalog prüfen > gleiche Antwort wie preview(), plus Kopf-Fehler */
    public function previewFile(string $json, string $platform): array
    {
        $p = ConfigFile::parse($json);
        $fail = static fn (string $code): array => ['ok' => false, 'revision' => '', 'changes' => [], 'errors' => [['id' => '', 'code' => $code]], 'locked' => []];
        if ($p['file'] === null) {
            return $fail((string) $p['error']);
        }
        $f = $p['file'];
        if ($f['sku'] !== $this->catalog->product || $f['platform'] !== $platform) {
            return $fail('product');
        }
        // andere Katalog-Version: erlaubt, solange alle IDs bekannt sind (preview lehnt sonst ab)
        $res = $this->preview($f['options'], '');
        $res['sameSchema'] = hash_equals($this->catalog->hash(), $f['schemaHash']);

        return $res;
    }

    // ---- anwenden ----

    public function apply(array $patch, string $expectedRevision, array $approvedFields): array
    {
        $fail = static fn (string $e): array => ['ok' => false, 'snapshot' => null, 'applied' => [], 'error' => $e];
        $approved = array_values(array_unique(array_map('strval', $approvedFields)));
        if ($approved === []) {
            return $fail('nothing');
        }
        $pre = $this->preview($patch, $expectedRevision);
        if (!$pre['ok']) {
            return $fail($pre['errors'][0]['code'] ?? 'invalid');
        }
        $ids = array_column($pre['changes'], 'id');
        if (array_diff($approved, $ids) !== []) {
            return $fail('not_approved');
        }
        // nur die gewählte Teilmenge: Abhängigkeiten und Kontrast neu prüfen
        $subset = array_intersect_key($patch, array_flip($approved));
        $sub = $this->preview($subset, $expectedRevision);
        if (!$sub['ok']) {
            return $fail($sub['errors'][0]['code'] ?? 'invalid');
        }
        $stored = $this->store->values();
        $new = $stored;
        foreach ($sub['changes'] as $c) {
            $new[$c['id']] = $c['new'];
        }
        if ($this->sanitize !== null) {
            $clean = ($this->sanitize)($new);
            if (!is_array($clean)) {
                return $fail('rejected');
            }
            $new = $clean;
        }
        $snap = $this->snapshot($stored, array_column($sub['changes'], 'id'), 'import');
        if ($snap === null) {
            return $fail('snapshot');
        }
        if (!$this->store->save($new)) {
            // zurück auf den alten Stand, Snapshot wieder raus
            $this->store->save($stored);
            $this->dropSnapshot($snap);

            return $fail('save');
        }

        return ['ok' => true, 'snapshot' => $snap, 'applied' => array_column($sub['changes'], 'id'), 'error' => null];
    }

    // ---- Snapshots ----

    /** @return list<array<string,mixed>> */
    public function snapshots(): array
    {
        return array_values(array_filter($this->store->snapshots(), static fn ($s): bool => is_array($s) && is_string($s['id'] ?? null)));
    }

    public function rollback(string $snapshotId): array
    {
        $snap = null;
        foreach ($this->snapshots() as $s) {
            if ($s['id'] === $snapshotId) {
                $snap = $s;
            }
        }
        if ($snap === null || !is_array($snap['before'] ?? null) || !is_array($snap['unset'] ?? null)) {
            return ['ok' => false, 'error' => 'unknown_snapshot'];
        }
        $allowed = array_flip($this->allowedIds());
        $stored = $this->store->values();
        $touch = array_merge(array_keys($snap['before']), $snap['unset']);
        foreach ($touch as $id) {
            if (!isset($allowed[(string) $id])) {
                return ['ok' => false, 'error' => 'invalid'];
            }
        }
        foreach ($snap['before'] as $id => $v) {
            if (OptionCatalog::check($this->catalog->option((string) $id), $v) !== null) {
                return ['ok' => false, 'error' => 'invalid'];
            }
        }
        // Zurückholen legt vorher selbst einen Stand an
        $back = $this->snapshot($stored, array_map('strval', $touch), 'rollback');
        $new = $stored;
        foreach ($snap['unset'] as $id) {
            unset($new[(string) $id]);
        }
        foreach ($snap['before'] as $id => $v) {
            $new[(string) $id] = $v;
        }
        if ($back === null || !$this->store->save($new)) {
            $this->store->save($stored);

            return ['ok' => false, 'error' => 'save'];
        }

        return ['ok' => true, 'error' => null];
    }

    /**
     * Stand der betroffenen Optionen vor der Änderung. Nur Optionen aus der Whitelist, nie mehr
     * @param array<string,mixed> $stored
     * @param list<string> $ids
     */
    private function snapshot(array $stored, array $ids, string $why): ?string
    {
        $before = [];
        $unset = [];
        foreach ($ids as $id) {
            if (array_key_exists($id, $stored)) {
                $before[$id] = $stored[$id];
            } else {
                $unset[] = $id;
            }
        }
        $id = 'snap-' . bin2hex(random_bytes(6));
        $list = $this->snapshots();
        $list[] = ['id' => $id, 'at' => $this->now(), 'why' => $why, 'before' => $before, 'unset' => $unset];
        // Ring: die ältesten fallen weg
        $list = array_slice($list, -self::MAX_SNAPSHOTS);

        return $this->store->saveSnapshots($list) ? $id : null;
    }

    private function dropSnapshot(string $id): void
    {
        $this->store->saveSnapshots(array_values(array_filter($this->snapshots(), static fn (array $s): bool => $s['id'] !== $id)));
    }

    private function may(string $entitlement): bool
    {
        return $this->allows !== null && ($this->allows)($entitlement) === true;
    }

    private function now(): string
    {
        return $this->clock !== null ? (string) ($this->clock)() : gmdate('Y-m-d\TH:i:s\Z');
    }

    /** Kontrastverhältnis zweier Hex-Farben (WCAG), kaputte Farbe = 1 */
    public static function ratio(string $a, string $b): float
    {
        $la = self::lum($a);
        $lb = self::lum($b);
        if ($la === null || $lb === null) {
            return 1.0;
        }
        [$hi, $lo] = $la >= $lb ? [$la, $lb] : [$lb, $la];

        return ($hi + 0.05) / ($lo + 0.05);
    }

    private static function lum(string $hex): ?float
    {
        if (preg_match(OptionCatalog::COLOR_RE, $hex) !== 1) {
            return null;
        }
        $h = ltrim($hex, '#');
        if (strlen($h) === 3) {
            $h = $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
        }
        $c = array_map(static function (string $x): float {
            $v = hexdec($x) / 255;

            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, str_split($h, 2));

        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }
}
