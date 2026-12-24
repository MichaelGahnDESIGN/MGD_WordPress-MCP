<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Install;

// Free-Lizenz Anmeldung + Aktiv-Meldung (docs/plans/FREE-LIZENZEN-PLAN.md). Läuft nur im Admin, nie im Shop-Frontend.
// Fehler werden geschluckt, das Plugin funktioniert immer voll weiter
final class InstallClient
{
    public const CLIENT_VERSION = '1.0.0';
    public const BASE_URL = 'https://theme.michael-gahn.de';
    public const PLATFORMS = ['jtl5', 'shopware6', 'woocommerce', 'wordpress'];
    public const DAY = 86400;
    // nach "verändert" nach 6 Stunden wieder fragen (nach dem Zurücksetzen der Dateien)
    public const WITHHELD_RETRY = 21600;
    public const RETRY_MIN = 3600;
    // private Produkte: NUR diese Adresse bekommt den Schlüssel
    public const DOWNLOAD_PREFIX = self::BASE_URL . '/download/';

    /** @var \Closure():int */
    private \Closure $clock;

    public function __construct(
        private readonly Transport $http,
        private readonly Store $store,
        private readonly string $product,
        private readonly string $platform,
        private readonly string $version,
        private readonly string $domain,
        ?\Closure $clock = null,
    ) {
        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $product) !== 1 || !in_array($platform, self::PLATFORMS, true)) {
            throw new \InvalidArgumentException('Produkt oder Shopsystem ungültig.');
        }
        $this->clock = $clock ?? static fn (): int => time();
    }

    public function product(): string
    {
        return $this->product;
    }

    /** Schalter "Installation melden", voreingestellt an */
    public function isEnabled(): bool
    {
        return ($this->state()['report'] ?? true) !== false;
    }

    public function setEnabled(bool $on): void
    {
        $st = $this->state();
        if (!$on && isset($st['install_id'], $st['key'])) {
            // abschalten = Eintrag auf der Plattform löschen
            try {
                $this->http->send('DELETE', self::BASE_URL . '/api/v1/installs', [
                    'X-MGD-Product' => $this->product,
                    'X-MGD-Install-Id' => (string) $st['install_id'],
                    'Authorization' => 'Bearer ' . $st['key'],
                ]);
            } catch (\Throwable) {
                // egal, Löschfrist räumt sonst nach 12 Monaten auf
            }
        }
        $next = ['report' => $on] + $st;
        if (!$on) {
            unset($next['install_id'], $next['key'], $next['last_ping'], $next['fails'], $next['next_try']);
        }
        $this->save($next);
    }

    /** Schlüssel fürs Laden eines privaten Pakets, für jede andere Adresse null */
    public function downloadKey(string $url): ?string
    {
        $key = $this->state()['key'] ?? null;

        $ours = str_starts_with($url, self::DOWNLOAD_PREFIX) && preg_match('/^[a-z0-9-]{1,80}$/D', substr($url, strlen(self::DOWNLOAD_PREFIX))) === 1;

        return $ours && is_string($key) && preg_match('/^[A-Za-z0-9_-]{20,100}$/D', $key) === 1 ? $key : null;
    }

    /**
     * Update-JSON holen. Mit Schalter an über die zählende Adresse, sonst/bei Ausfall die feste Datei.
     * Gibt den JSON-Text zurück oder null.
     */
    public function fetchUpdates(): ?string
    {
        if ($this->isEnabled() && !$this->inBackoff()) {
            $body = $this->report();
            if ($body !== null) {
                return $body;
            }
        }
        // verändert gemeldet / Konto nötig: kein Ausweichen auf die feste Datei, sonst wäre die Sperre sinnlos
        if ($this->isEnabled() && $this->withheld() !== null) {
            return null;
        }
        // Dienst verlangt ein Konto (Schalter in der Plattform-Admin) und die Meldung ist aus: dann gibt es über den Dienst keine Updates
        if (!$this->isEnabled() && $this->accountRequired()) {
            return null;
        }
        try {
            $r = $this->http->send('GET', self::BASE_URL . '/plugin-updates/' . $this->product . '.json', []);

            return $r->status === 200 ? $r->body : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Aktiv-Meldung, höchstens 1x am Tag. $force = beim Installieren/Aktivieren/Aktualisieren.
     * true = gemeldet
     */
    public function ping(bool $force = false): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }
        $st = $this->state();
        $now = ($this->clock)();
        if (!$force && (((int) ($st['last_ping'] ?? 0)) > $now - self::DAY || $this->inBackoff())) {
            return false;
        }

        return $this->report() !== null;
    }

    /**
     * Update wird vom Dienst nicht angeboten (null = alles normal). why: modified = Dateien weichen vom Original ab, account = Seite ist mit keinem Konto verbunden
     * @return array{at:int,why:string}|null
     */
    public function withheld(): ?array
    {
        $w = $this->state()['withheld'] ?? null;
        if (!is_array($w) || !isset($w['at']) || (int) $w['at'] < ($this->clock)() - 30 * self::DAY) {
            return null;
        }

        return ['at' => (int) $w['at'], 'why' => ($w['why'] ?? 'modified') === 'account' ? 'account' : 'modified'];
    }

    /** Plattform hat zuletzt gemeldet, dass Updates ein Konto brauchen (30 Tage gültig) */
    public function accountRequired(): bool
    {
        return (int) ($this->state()['account_required'] ?? 0) > ($this->clock)() - 30 * self::DAY;
    }

    /**
     * Original neu holen (Knopf "Auf Originalzustand zurücksetzen"): Update-JSON auch für veränderte Installationen.
     * Braucht einen gültigen Schlüssel und eine eingeschaltete Meldung. Null = geht gerade nicht
     */
    public function fetchOriginal(): ?string
    {
        if (!$this->isEnabled() || !is_string($this->state()['key'] ?? null)) {
            return null;
        }

        return $this->report(true);
    }

    /** Statuszeile für die Update-Seite */
    public function status(): string
    {
        $st = $this->state();
        if (!$this->isEnabled()) {
            return 'Meldung ist ausgeschaltet.';
        }
        if (isset($st['last_ping'])) {
            return 'Zuletzt gemeldet: ' . gmdate('d.m.Y', (int) $st['last_ping']) . '.';
        }

        return isset($st['fails']) ? 'Plattform gerade nicht erreichbar, neuer Versuch später.' : 'Noch nicht gemeldet.';
    }

    private function report(bool $reset = false): ?string
    {
        $st = $this->state();
        $id = is_string($st['install_id'] ?? null) && self::isUuid($st['install_id']) ? $st['install_id'] : self::uuid();
        $h = [
            'X-MGD-Install-Id' => $id,
            'X-MGD-Platform' => $this->platform,
            'X-MGD-Domain' => $this->domain,
            'X-MGD-Version' => $this->version,
        ];
        if (is_string($st['key'] ?? null) && $st['key'] !== '') {
            $h['Authorization'] = 'Bearer ' . $st['key'];
            // Manipulationsschutz: nur mit Schlüssel und nur, wenn das Kit einen bestätigten Befund hat
            $h += IntegrityReport::headers($this->product, $this->version);
            if ($reset) {
                $h['X-MGD-Reset'] = '1';
            }
        }
        $now = ($this->clock)();
        try {
            $r = $this->http->send('GET', self::BASE_URL . '/api/v1/updates/' . $this->product . '.json', $h);
        } catch (\Throwable) {
            $r = null;
        }
        if ($r === null || $r->status === 0 || $r->status >= 500) {
            // Ausfall: 1h, 2h, 4h ... höchstens 1 Tag
            $fails = (int) ($st['fails'] ?? 0) + 1;
            $this->save(['install_id' => $id, 'fails' => $fails, 'next_try' => $now + min(self::DAY, self::RETRY_MIN * 2 ** min($fails - 1, 5))] + $st);

            return null;
        }
        $key = $r->headers['x-mgd-install-key'] ?? '';
        $keyOk = preg_match('/^[A-Za-z0-9_-]{20,100}$/D', $key) === 1;
        $needAccount = ($r->headers['x-mgd-account-required'] ?? '') === '1';
        $why = $r->headers['x-mgd-update-withheld'] ?? '';
        if ($r->status === 403 && in_array($why, ['modified', 'account'], true)) {
            // Dateien verändert / kein Konto: der offizielle Dienst bietet kein Update an. Das Plugin läuft normal weiter (kein Sperren)
            $this->save(['install_id' => $id, 'withheld' => ['at' => $now, 'why' => $why], 'next_try' => $now + self::WITHHELD_RETRY]
                + ($keyOk ? ['key' => $key] : []) + ($needAccount ? ['account_required' => $now] : []) + $st);

            return null;
        }
        if ($r->status !== 200) {
            // 404/429/3xx: nicht bei jedem Admin-Aufruf neu fragen
            $this->save(['install_id' => $id, 'next_try' => $now + self::DAY] + $st);

            return null;
        }
        $next = ['install_id' => $id, 'last_ping' => $now] + $st;
        unset($next['fails'], $next['next_try'], $next['withheld']);
        $needAccount ? $next['account_required'] = $now : $next = array_diff_key($next, ['account_required' => 1]);
        if ($keyOk) {
            $next['key'] = $key;
        } elseif (($r->headers['x-mgd-install-key-invalid'] ?? '') === '1') {
            // Schlüssel passt nicht mehr (z. B. zwei Tabs gleichzeitig) > wegwerfen, nächste Meldung holt einen neuen
            unset($next['key'], $next['last_ping']);
        }
        $this->save($next);

        return $r->body;
    }

    private function inBackoff(): bool
    {
        return ((int) ($this->state()['next_try'] ?? 0)) > ($this->clock)();
    }

    /** @return array<string,mixed> */
    private function state(): array
    {
        try {
            return $this->store->load();
        } catch (\Throwable) {
            return [];
        }
    }

    /** @param array<string,mixed> $st */
    private function save(array $st): void
    {
        try {
            $this->store->save($st);
        } catch (\Throwable) {
            // Speichern kaputt, nächster Admin-Aufruf versucht es wieder
        }
    }

    public static function isUuid(string $s): bool
    {
        return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/D', $s) === 1;
    }

    private static function uuid(): string
    {
        $b = random_bytes(16);
        $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
        $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
    }
}
