<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Install;

// Automatische Updates mit Konto (docs/INSTALL-CLIENT.md). Aus, bis der Kunde sie einschaltet. Läuft nur im Admin, nie im Shop-Frontend.
// Fehler werden geschluckt, das Plugin funktioniert immer voll weiter
final class InstallClient
{
    public const CLIENT_VERSION = '1.0.0';
    public const BASE_URL = 'https://theme.michael-gahn.de';
    public const PLATFORMS = ['jtl5', 'shopware6', 'woocommerce', 'wordpress'];
    public const DAY = 86400;
    // Schalter im Zustand, neuer Name seit Kit 1.37: der alte ("report") war voreingestellt an
    public const SWITCH = 'auto_updates';
    // ohne Konto nach 6 Stunden wieder fragen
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
        // nur die öffentliche Datei holen, nie anmelden (inaktive Plugins in WP). Der Aufrufer prüft vorher den Schalter
        private readonly bool $publicOnly = false,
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

    /** Schalter "Automatische Updates", voreingestellt AUS. Ohne Schalter geht von hier nichts an theme.michael-gahn.de */
    public function isEnabled(): bool
    {
        return self::on($this->state());
    }

    /**
     * Zustand lesen, auch für Kit-Teile ohne Client. Alte Stände (nur "report", war voreingestellt an) zählen bewusst NICHT als Zustimmung
     * @param array<string,mixed> $st
     */
    public static function on(array $st): bool
    {
        return ($st[self::SWITCH] ?? false) === true && ($st['report'] ?? true) !== false;
    }

    /** Einschalten meldet sofort an (dann gibt es den Schlüssel zum Verbinden mit dem Konto), Ausschalten löscht den Eintrag auf der Plattform */
    public function setEnabled(bool $on): void
    {
        if (!$on) {
            $this->signOff();
        }
        // report mitziehen: ältere Kit-Kopien auf derselben Seite lesen noch den alten Namen
        $this->save([self::SWITCH => $on, 'report' => $on] + $this->state());
        if ($on) {
            $this->ping(true);
        }
    }

    /** Abmelden (auch beim Deinstallieren): Eintrag auf der Plattform + lokale Anmeldung weg, der Schalter bleibt wie er ist */
    public function signOff(): void
    {
        $st = $this->state();
        if (isset($st['install_id'], $st['key'])) {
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
        unset($st['install_id'], $st['key'], $st['last_ping'], $st['fails'], $st['next_try'], $st['withheld'], $st['account_ok'], $st['account_required']);
        $this->save($st);
    }

    /**
     * Warum gibt es hier keine automatischen Updates? Entscheidet nur der Shop selbst, ohne Netz
     * off = Schalter aus, modified = Dateien weichen vom Original ab, custom = von uns angepasstes Paket ohne Update-Vereinbarung, null = nichts im Weg
     */
    public function blocked(): ?string
    {
        if ($this->publicOnly) {
            return null;
        }
        if (!$this->isEnabled()) {
            return 'off';
        }

        if (LocalCheck::changed($this->product, $this->version)) {
            return 'modified';
        }

        return LocalCheck::custom($this->product, $this->version) ? 'custom' : null;
    }

    /** true = automatische Updates laufen (Schalter an, Dateien original, Konto verbunden) */
    public function autoReady(): bool
    {
        return $this->publicOnly || ($this->blocked() === null && $this->withheld() === null && isset($this->state()['account_ok']));
    }

    /** Schlüssel fürs Laden eines privaten Pakets, für jede andere Adresse null */
    public function downloadKey(string $url): ?string
    {
        $key = $this->state()['key'] ?? null;

        // Schalter aus = der Schlüssel (evtl. noch von früher da) geht nirgends hin
        $ours = $this->isEnabled() && str_starts_with($url, self::DOWNLOAD_PREFIX) && preg_match('/^[a-z0-9-]{1,80}$/D', substr($url, strlen(self::DOWNLOAD_PREFIX))) === 1;

        return $ours && is_string($key) && preg_match('/^[A-Za-z0-9_-]{20,100}$/D', $key) === 1 ? $key : null;
    }

    /**
     * Update-JSON holen, null = kein Angebot.
     * Automatisch nur mit Schalter an + Konto + unveränderten Dateien. $manual = jemand hat gerade auf "Jetzt prüfen" geklickt:
     * dann geht auch die öffentliche Datei, ohne Kennung und ohne Domain (zum Selbst-Herunterladen, siehe autoReady())
     */
    public function fetchUpdates(bool $manual = false): ?string
    {
        // inaktive Plugins (publicOnly) fragen nie nach der Lizenz, die bleiben bei der bisherigen
        if ($this->publicOnly) {
            return $this->publicFile();
        }
        $body = $this->offerBody($manual);

        return $body === null ? null : $this->licensed($body);
    }

    private function offerBody(bool $manual): ?string
    {
        if ($this->blocked() === null) {
            $body = $this->inBackoff() ? null : $this->report();
            if ($body !== null) {
                return $body;
            }
            // Dienst nur gerade nicht erreichbar > feste Datei, aber nur wenn das Konto schon mal bestätigt war
            if ($this->autoReady()) {
                return $this->publicFile();
            }
        }

        return $manual ? $this->publicFile() : null;
    }

    /** öffentliche Update-Datei, ohne Kopfzeilen mit Kennung */
    private function publicFile(): ?string
    {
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
     * Dienst bietet nichts an, weil die Seite mit keinem Konto verbunden ist (null = alles normal)
     * @return array{at:int,why:string}|null
     */
    public function withheld(): ?array
    {
        $w = $this->state()['withheld'] ?? null;
        // "modified" stammt aus alten Kit-Ständen, das prüft jetzt nur noch der Shop selbst
        if (!is_array($w) || ($w['why'] ?? '') !== 'account' || (int) ($w['at'] ?? 0) < ($this->clock)() - 30 * self::DAY) {
            return null;
        }

        return ['at' => (int) $w['at'], 'why' => 'account'];
    }

    /** Fassung vom Lizenzvertrag, die im Konto noch fehlt (nur Pro), null = nichts offen */
    public function openContract(): ?int
    {
        $n = $this->isEnabled() ? ($this->state()['contract'] ?? null) : null;

        return is_int($n) && $n > 0 ? $n : null;
    }

    /** Konto ist jetzt verbunden > nicht erst die Wartezeit absitzen. true = war deswegen angehalten */
    public function accountConnected(): bool
    {
        if ($this->withheld() === null) {
            return false;
        }
        $st = $this->state();
        unset($st['withheld'], $st['next_try']);
        $this->save($st);

        return true;
    }

    /**
     * Original neu holen (Knopf "Auf Originalzustand zurücksetzen"), immer ein ausdrücklicher Klick.
     * Mit Schalter an über den Dienst, sonst über die öffentliche Datei. Null = geht gerade nicht
     */
    public function fetchOriginal(): ?string
    {
        $body = $this->isEnabled() && is_string($this->state()['key'] ?? null) ? $this->report(true) : null;

        $body ??= $this->publicFile();
        $o = $body === null ? null : LicenseChange::offer($body);
        // Zurücksetzen ist nie ein Lizenzwechsel: neue Lizenz nur, wenn sie hier schon installiert ist und (bei neuerer Version) angenommen wurde
        $new = $o !== null && version_compare($this->version, $o['since'], '>=') && ($o['version'] === $this->version || $this->acceptedTerms() >= $o['terms']);

        return $new ? LicenseChange::apply((string) $body) : $body;
    }

    /**
     * Update-Datei mit Lizenzwechsel: neue Version erst nach Annahme, sonst bleibt es bei der bisherigen Lizenz. Merkt sich das Angebot für die Anzeige.
     * Öffentlich, weil der JTL-Update-Client seine Datei selbst holt
     */
    public function licensed(string $body): string
    {
        $o = LicenseChange::offer($body);
        $st = $this->state();
        if (($st['license_offer'] ?? null) !== $o && (json_decode($body, true)['product'] ?? null) === $this->product) {
            $o === null ? $st = array_diff_key($st, ['license_offer' => 1]) : $st['license_offer'] = $o;
            $this->save($st);
        }

        return $o !== null && $this->acceptedTerms() >= $o['terms'] ? LicenseChange::apply($body) : $body;
    }

    /**
     * Muss der Kunde gerade einer Lizenz zustimmen? $type/$terms = Lizenzdatei im installierten Paket (gpl2, gpl3, mgd, other, none + Fassung des MGD-Lizenzvertrags)
     * installed = true: die Version unter der neuen Fassung ist schon da (von Hand oder neu installiert), dann nur noch annehmen. gpl = der Satz zur GPL passt
     * @return array{version:string,terms:int,free:bool,installed:bool,gpl:bool,declined:bool}|null
     */
    public function licensePrompt(string $type, int $terms = 0): ?array
    {
        if ($this->publicOnly || str_ends_with($this->product, '-pro')) {
            return null;
        }
        $o = $this->state()['license_offer'] ?? null;
        $o = is_array($o) && is_string($o['version'] ?? null) && is_string($o['since'] ?? null) && is_int($o['terms'] ?? null) ? $o : null;
        // verglichen wird immer mit der Fassung im Paket, eine ältere Annahme reicht nicht
        if ($type === 'mgd' && $terms >= LicenseChange::FIRST_TERMS && $this->acceptedTerms() < $terms) {
            return ['version' => $this->version, 'terms' => $terms, 'free' => $o === null || ($o['free'] ?? false) === true, 'installed' => true, 'gpl' => false, 'declined' => false];
        }
        if ($o === null || $this->acceptedTerms() >= $o['terms'] || version_compare($o['version'], $this->version, '<=')) {
            return null;
        }

        return ['version' => $o['version'], 'terms' => $o['terms'], 'free' => ($o['free'] ?? false) === true, 'installed' => false, 'gpl' => $type === 'gpl2' || $type === 'gpl3',
            'declined' => ($this->state()['license_declined'] ?? '') === $o['version']];
    }

    /** Annahme nur mit gesetztem Haken und für genau die angezeigte Version. Gespeichert wird nur hier im Shop, mit der angezeigten Fassung */
    public function acceptLicense(string $type, string $version, bool $confirmed, int $terms = 0): bool
    {
        $p = $this->licensePrompt($type, $terms);
        if (!$confirmed || $p === null || $p['version'] !== $version) {
            return false;
        }
        $st = $this->state();
        unset($st['license_declined']);
        $this->save(['license_accept' => ['terms' => $p['terms'], 'version' => $version, 'at' => ($this->clock)()]] + $st);

        return $this->acceptedTerms() === $p['terms'];
    }

    /** "Bei der ... Version bleiben": für diese Version nicht mehr aufdrängen */
    public function declineLicense(string $version): void
    {
        if (preg_match(LicenseChange::VERSION_RE, $version) === 1) {
            $this->save(['license_declined' => $version] + $this->state());
        }
    }

    private function acceptedTerms(): int
    {
        return (int) ($this->state()['license_accept']['terms'] ?? 0);
    }

    /** Statuszeile für die Update-Seite */
    public function status(): string
    {
        $st = $this->state();
        $why = $this->blocked();
        if ($why === 'off') {
            return 'Automatische Updates sind aus. Neue Versionen kannst du jederzeit selbst herunterladen und einspielen.';
        }
        if ($why === 'modified') {
            return 'Eingeschaltet, aber angehalten: Originaldateien wurden verändert. Mit „Auf Originalzustand zurücksetzen“ sind automatische Updates wieder möglich.';
        }
        if ($why === 'custom') {
            return 'Eingeschaltet, aber angehalten: Dieses Paket hat Michael Gahn DESIGN für dich angepasst, ein automatisches Update würde die Anpassung überschreiben. Neue Versionen bekommst du direkt von uns.';
        }
        if ($this->withheld() !== null) {
            return 'Eingeschaltet, aber noch nicht aktiv: Verbinde diese Seite mit deinem Konto auf theme.michael-gahn.de.';
        }
        if (isset($st['last_ping'])) {
            return 'Automatische Updates sind an. Zuletzt geprüft: ' . gmdate('d.m.Y', (int) $st['last_ping']) . '.';
        }

        return isset($st['fails']) ? 'theme.michael-gahn.de ist gerade nicht erreichbar, neuer Versuch später.' : 'Eingeschaltet, noch nicht geprüft.';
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
            // Kunde hat automatische Updates selbst eingeschaltet > der Dienst verlangt dafür ein Konto
            'X-MGD-Auto-Updates' => '1',
        ];
        if (is_string($st['key'] ?? null) && $st['key'] !== '') {
            $h['Authorization'] = 'Bearer ' . $st['key'];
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
        $invalid = ($r->headers['x-mgd-install-key-invalid'] ?? '') === '1';
        $why = $r->headers['x-mgd-update-withheld'] ?? '';
        if ($r->status === 403 && $why === 'account') {
            // kein Konto: der Dienst bietet kein automatisches Update an. Das Plugin läuft normal weiter (kein Sperren)
            $next = ['install_id' => $id, 'withheld' => ['at' => $now, 'why' => $why], 'next_try' => $now + self::WITHHELD_RETRY] + ($keyOk ? ['key' => $key] : []) + $st;
            unset($next['account_ok'], $next['fails']);
            if (!$keyOk && $invalid) {
                // Schlüssel gilt nicht mehr > gleich beim nächsten Mal neu anmelden
                unset($next['key'], $next['next_try']);
            }
            $this->save($next);

            return null;
        }
        if ($r->status !== 200) {
            // 404/429/3xx: nicht bei jedem Admin-Aufruf neu fragen
            $this->save(['install_id' => $id, 'next_try' => $now + self::DAY] + $st);

            return null;
        }
        // 200 gibt es für diese Kopfzeilen nur mit verbundenem Konto
        $next = ['install_id' => $id, 'last_ping' => $now, 'account_ok' => $now] + $st;
        unset($next['fails'], $next['next_try'], $next['withheld'], $next['account_required'], $next['contract']);
        // Pro: neuere Version wartet auf die Annahme im Konto, bis dahin kommt die letzte Version davor
        if (preg_match('/^[1-9][0-9]{0,3}$/D', $r->headers['x-mgd-contract'] ?? '') === 1) {
            $next['contract'] = (int) $r->headers['x-mgd-contract'];
        }
        if ($keyOk) {
            $next['key'] = $key;
        } elseif ($invalid) {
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
