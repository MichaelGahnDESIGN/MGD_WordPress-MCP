<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\License;

use Mgd\WordPressMcp\Kit\Install\{Store, Transport};

// Tagescheck (kit-125-schnittstelle.md Abschnitt 3): Lizenz fragen + lokal Prüfsummen vergleichen
// Gesendet wird nur Domain + Schlüssel (macht der LicenseClient), die Prüfsummen-Liste holt man ohne Schlüssel
// Server weg oder Liste 404 > nix tun. Dateien verändert > nur warnen (Hinweis + einmal Mail an den Admin), Pro bleibt, nie löschen. Der Befund bleibt im Shop, an den Update-Dienst geht davon nichts
final class DailyCheck
{
    public const URL_PREFIX = 'https://theme.michael-gahn.de/api/v1/checksums/';
    public const INTERVAL = 86400;
    public const MAX_JITTER = 3600;
    // Befund erst melden, wenn er bei zwei Läufen hintereinander da war (Dateien mitten im Update, Cache-Plugins usw. = kein Fehlalarm)
    public const CONFIRM_AFTER = 43200;
    public const MAX_REPORT_FILES = 20;

    public const OK = 'ok';
    public const CHANGED = 'changed';
    public const NONE = 'none';

    private readonly \Closure $now;

    /**
     * @param Store $state eigener Speicher (nicht der vom LicenseClient, der überschreibt alles)
     * @param array<string,string> $keys kid => öffentlicher Schlüssel base64 (fest im Plugin)
     */
    public function __construct(
        // null = Theme/Gratis-Plugin, dann keine Lizenzfrage
        private readonly ?LicenseClient $license,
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

    /**
     * Befund für den Install-Client (nur lokal, wird nie gesendet): verändert = keine automatischen Updates. null = kein Befund:
     * noch nicht geprüft, Liste fehlt/leer, andere Version oder Veränderung noch nicht bestätigt
     * @return array{state:string,files:list<string>}|null
     */
    public static function reportIn(Store $state, string $version, int $now): ?array
    {
        return self::reportAll([$state], $version, $now);
    }

    /**
     * Mehrere Ordner (Plugin + mitgeliefertes Theme): irgendwo bestätigt verändert = verändert, sonst irgendwo ok = ok
     * @param list<Store> $stores
     * @return array{state:string,files:list<string>}|null
     */
    public static function reportAll(array $stores, string $version, int $now): ?array
    {
        $ok = false;
        $changed = [];
        foreach ($stores as $st) {
            try {
                $s = $st->load();
                if (($s['version'] ?? null) !== $version || !is_array($s['list'] ?? null) || !is_array($s['list']['files'] ?? null) || !is_string($s['list']['sku'] ?? null)
                    || ($s['list']['version'] ?? null) !== $version) {
                    continue;
                }
                $prefix = is_string($s['prefix'] ?? null) && preg_match('/^[A-Za-z0-9._\-\/]{0,120}$/D', $s['prefix']) === 1 ? $s['prefix'] : '';
                $files = array_values(array_filter((array) ($s['changed'] ?? []), static fn (mixed $f): bool => is_string($f) && preg_match(ChecksumList::PATH_RE, $f) === 1));
                $since = (int) ($s['changed_since'] ?? 0);
                if (($s['integrity'] ?? null) === self::OK) {
                    $ok = true;
                } elseif (($s['integrity'] ?? null) === self::CHANGED && $files !== [] && $since > 0 && $now - $since >= self::CONFIRM_AFTER) {
                    foreach ($files as $f) {
                        $changed[] = $prefix . $f;
                    }
                }
            } catch (\Throwable) {
            }
        }
        if (!$ok && $changed === []) {
            return null;
        }

        return ['state' => $changed === [] ? 'ok' : 'changed', 'files' => array_slice(array_values(array_unique($changed)), 0, self::MAX_REPORT_FILES)];
    }

    /**
     * Nach "Auf Originalzustand zurücksetzen": alten Befund vergessen, nächster Lauf prüft gleich neu
     * Bis dahin gibt es keinen Befund, automatische Updates laufen also sofort wieder
     */
    public static function forget(Store $state): void
    {
        try {
            $s = $state->load();
            if ($s !== []) {
                $state->save(['integrity' => self::NONE, 'changed' => [], 'changed_since' => 0, 'checked' => 0, 'notified' => ''] + $s);
            }
        } catch (\Throwable) {
        }
    }

    /** schon 24 Stunden her? Für Plattformen ohne eigenen Cron (JTL) */
    public function due(): bool
    {
        return ($this->now)() - (int) ($this->state->load()['checked'] ?? 0) >= self::INTERVAL;
    }

    /** Dateien als verändert erkannt > Hinweis im Admin (schaltet seit 1.29 nix mehr ab) */
    public function filesChanged(): bool
    {
        return self::changedIn($this->state);
    }

    /**
     * Ein Lauf. Rückgabe: Ergebnis für die Anzeige, nie eine Ausnahme
     * @return array{integrity:string,changed:list<string>,valid:bool,reason:string,checked:int,notify:bool}
     */
    public function run(string $sku, string $version, string $pluginDir, string $prefix = '', string $customDir = ''): array
    {
        try {
            return $this->work($sku, $version, $pluginDir, $prefix, $customDir !== '' ? $customDir : $pluginDir);
        } catch (\Throwable) {
            return ['integrity' => self::NONE, 'changed' => [], 'valid' => false, 'reason' => 'error', 'checked' => ($this->now)(), 'notify' => false];
        }
    }

    private function work(string $sku, string $version, string $dir, string $prefix, string $customDir): array
    {
        $now = ($this->now)();
        // Git-Checkout = Entwickler, da nicht meckern und nichts melden
        if (file_exists(rtrim($dir, '/') . '/.git')) {
            return ['integrity' => self::NONE, 'changed' => [], 'valid' => true, 'reason' => 'git', 'checked' => $now, 'notify' => false];
        }
        $prev = $this->state->load();
        $st = ['valid' => true, 'reason' => 'free'];
        if ($this->license !== null) {
            $this->license->refresh();
            $st = $this->license->state();
        }
        // nach einem Update zählt der alte Befund nicht mehr
        $same = ($prev['version'] ?? $version) === $version;
        $integrity = $same && is_string($prev['integrity'] ?? null) ? $prev['integrity'] : self::NONE;
        $fresh = false;
        $changed = $same && is_array($prev['changed'] ?? null) ? array_values(array_filter($prev['changed'], 'is_string')) : [];
        if (!$st['valid']) {
            // ohne gültige Lizenz gibt es nichts zu prüfen, alten Befund nicht mitschleppen
            $integrity = self::NONE;
            $changed = [];
        } else {
            $list = $this->list($sku, $version, $prev);
            // von uns angepasstes Kundenpaket: die signierte Zusatzliste im Plugin-Ordner gilt mit
            $want = $list === null ? null : CustomPackage::apply($list, CustomPackage::read($customDir, $this->keys, $sku, $version));
            $scope = $want !== null && $this->license === null ? FreeIntegrity::scope($want, $prefix) : $want;
            $fresh = $scope !== null && $scope !== [];
            if ($fresh) {
                $changed = ChecksumList::changed($dir, $scope);
                $integrity = $changed === [] ? self::OK : self::CHANGED;
                $prev['list'] = ['sku' => $sku, 'version' => $version, 'files' => $list];
            }
        }
        // Mail nur einmal je Befund: gleiche Dateien + Version = schon gemeldet. Heil = vergessen, Netz weg = nix ändern
        $notified = is_string($prev['notified'] ?? null) ? $prev['notified'] : '';
        $notify = false;
        if ($fresh && $integrity === self::CHANGED) {
            $fp = hash('sha256', $version . "\n" . implode("\n", $changed));
            $notify = $fp !== $notified;
            $notified = $fp;
        } elseif ($fresh && $integrity === self::OK) {
            $notified = '';
        }
        // seit wann steht der Befund "verändert" (für die Bestätigung, bevor etwas gemeldet wird)
        $since = $integrity === self::CHANGED ? (($prev['integrity'] ?? null) === self::CHANGED && $same && (int) ($prev['changed_since'] ?? 0) > 0 ? (int) $prev['changed_since'] : $now) : 0;
        $out = ['integrity' => $integrity, 'changed' => array_slice($changed, 0, 20), 'valid' => $st['valid'], 'reason' => $st['reason'], 'checked' => $now, 'notify' => $notify];
        $this->state->save($out + ['list' => $prev['list'] ?? null, 'notified' => $notified, 'version' => $version, 'changed_since' => $since, 'prefix' => $prefix]);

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
