<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\License;

use Mgd\WordPressMcp\Kit\Install\{Store, Transport};

// Tagescheck (kit-125-schnittstelle.md Abschnitt 3): Lizenz fragen + lokal Prüfsummen vergleichen
// Gesendet wird nur Domain + Schlüssel (macht der LicenseClient), die Prüfsummen-Liste holt man ohne Schlüssel
// Server weg oder Liste 404 > nix abschalten. Dateien verändert > nur Pro aus, Free bleibt, nie löschen, nie melden
final class DailyCheck
{
    public const URL_PREFIX = 'https://theme.michael-gahn.de/api/v1/checksums/';
    public const INTERVAL = 86400;
    public const MAX_JITTER = 3600;

    public const OK = 'ok';
    public const CHANGED = 'changed';
    public const NONE = 'none';

    private readonly \Closure $now;

    /**
     * @param Store $state eigener Speicher (nicht der vom LicenseClient, der überschreibt alles)
     * @param array<string,string> $keys kid => öffentlicher Schlüssel base64 (fest im Plugin)
     */
    public function __construct(
        private readonly LicenseClient $license,
        private readonly Store $state,
        private readonly ?Transport $http,
        private readonly array $keys,
        ?\Closure $now = null,
    ) {
        $this->now = $now ?? static fn (): int => time();
    }

    /** zufälliger Versatz 0 bis 60 Minuten, damit nicht alle Shops gleichzeitig fragen */
    public static function jitter(): int
    {
        return random_int(0, self::MAX_JITTER);
    }

    /** Zeit für den nächsten Lauf (Unix) */
    public function nextRun(): int
    {
        $last = (int) ($this->state->load()['checked'] ?? 0);

        return ($last > 0 ? $last : ($this->now)()) + self::INTERVAL + self::jitter();
    }

    /** Befund aus dem Speicher lesen, ohne den ganzen Check zu bauen (für den LicenseClient) */
    public static function changedIn(Store $state): bool
    {
        try {
            return ($state->load()['integrity'] ?? self::NONE) === self::CHANGED;
        } catch (\Throwable) {
            return false;
        }
    }

    /** schon 24 Stunden her? Für Plattformen ohne eigenen Cron (JTL) */
    public function due(): bool
    {
        return ($this->now)() - (int) ($this->state->load()['checked'] ?? 0) >= self::INTERVAL;
    }

    /** Dateien als verändert erkannt > LicenseClient schaltet Pro aus */
    public function filesChanged(): bool
    {
        return self::changedIn($this->state);
    }

    /**
     * Ein Lauf. Rückgabe: Ergebnis für die Anzeige, nie eine Ausnahme
     * @return array{integrity:string,changed:list<string>,valid:bool,reason:string,checked:int}
     */
    public function run(string $sku, string $version, string $pluginDir): array
    {
        try {
            return $this->work($sku, $version, $pluginDir);
        } catch (\Throwable) {
            return ['integrity' => self::NONE, 'changed' => [], 'valid' => false, 'reason' => 'error', 'checked' => ($this->now)()];
        }
    }

    private function work(string $sku, string $version, string $dir): array
    {
        $now = ($this->now)();
        $prev = $this->state->load();
        $this->license->refresh();
        $st = $this->license->state();
        $integrity = is_string($prev['integrity'] ?? null) ? $prev['integrity'] : self::NONE;
        $changed = is_array($prev['changed'] ?? null) ? array_values(array_filter($prev['changed'], 'is_string')) : [];
        if (!$st['valid']) {
            // ohne gültige Lizenz gibt es nichts zu prüfen, alten Befund nicht mitschleppen
            $integrity = self::NONE;
            $changed = [];
        } else {
            $list = $this->list($sku, $version, $prev);
            if ($list !== null) {
                $changed = ChecksumList::changed($dir, $list);
                $integrity = $changed === [] ? self::OK : self::CHANGED;
                $prev['list'] = ['sku' => $sku, 'version' => $version, 'files' => $list];
            }
        }
        $out = ['integrity' => $integrity, 'changed' => array_slice($changed, 0, 20), 'valid' => $st['valid'], 'reason' => $st['reason'], 'checked' => $now];
        $this->state->save($out + ['list' => $prev['list'] ?? null]);

        return $out;
    }

    /** @return array<string,string>|null null = nicht da oder nicht prüfbar > nichts tun */
    private function list(string $sku, string $version, array $prev): ?array
    {
        $c = $prev['list'] ?? null;
        if (is_array($c) && ($c['sku'] ?? null) === $sku && ($c['version'] ?? null) === $version && is_array($c['files'] ?? null)) {
            return $c['files'];
        }
        if ($this->http === null || preg_match(ChecksumList::SKU_RE, $sku) !== 1 || preg_match(ChecksumList::VERSION_RE, $version) !== 1) {
            return null;
        }
        try {
            $res = $this->http->send('GET', self::URL_PREFIX . $sku . '/' . $version, ['Accept' => 'application/json']);
        } catch (\Throwable) {
            return null;
        }

        // 404 = Funktion noch nicht da, 429/5xx = später nochmal
        return $res->status === 200 ? ChecksumList::verify($res->body, $this->keys, $sku, $version) : null;
    }
}
