<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Account;

use Mgd\WordPressMcp\Kit\Install\InstallClient;
use Mgd\WordPressMcp\Kit\License\{CurlPost, HttpPost};

// Konto verbinden (Kit 1.19/1.20), ohne Shopsystem: WP AccountLink, Shopware ApiHandler, JTL Dashboard nutzen das hier
// Ausweis = Installations-ID + Schlüssel vom Install-Client, geht nur an theme.michael-gahn.de, nie ins HTML
final class Account
{
    public const BASE = 'https://theme.michael-gahn.de';
    public const CACHE = 'account';
    public const CACHE_TTL = 600;
    public const OPEN_TTL = 60;
    // Prüfwort für den Domain-Rückruf, 5 Min
    public const VERIFY_PREFIX = 'verify_';
    public const VERIFY_TTL = 300;
    public const ID_RE = '/^[a-f0-9]{32}$/D';

    /**
     * @param array{product:string,install_id:string,key:string}|null $cred
     * @param \Closure(string):mixed $get Zwischenspeicher lesen (abgelaufen = null)
     * @param \Closure(string,mixed,int):void $set schreiben mit Laufzeit in s
     * @param \Closure(string):void $del löschen
     */
    public function __construct(
        private readonly ?array $cred,
        private readonly \Closure $get,
        private readonly \Closure $set,
        private readonly \Closure $del,
        private readonly ?HttpPost $http = null,
        private readonly string $agent = 'MGD-Kit',
        private readonly bool $waiting = false,
        // weitere MGD-Plugins derselben Seite {product, install_id, key}, max 30
        private readonly array $also = [],
    ) {
    }

    /** Ausweis aus dem Install-Client-Zustand, null = automatische Updates aus oder noch keine Anmeldung @return array{product:string,install_id:string,key:string}|null */
    public static function credentials(array $st, string $product): ?array
    {
        if (!InstallClient::on($st) || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $product) !== 1) {
            return null;
        }
        $id = is_string($st['install_id'] ?? null) ? $st['install_id'] : '';
        $key = is_string($st['key'] ?? null) ? $st['key'] : '';
        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/D', $id) !== 1 || preg_match('/^[A-Za-z0-9_-]{20,100}$/D', $key) !== 1) {
            return null;
        }

        return ['product' => $product, 'install_id' => $id, 'key' => $key];
    }

    // automatische Updates an? Standard wie im Install-Client: nein
    public static function reports(array $st): bool
    {
        return InstallClient::on($st);
    }

    public function hasCredentials(): bool
    {
        return $this->cred !== null;
    }

    /** @return array{0:int,1:array<string,mixed>} Status 0 = keine Verbindung */
    public function call(string $action, array $extra = []): array
    {
        if ($this->cred === null) {
            return [0, []];
        }
        try {
            $r = ($this->http ?? new CurlPost($this->agent))->post(
                self::BASE . '/api/connect/' . $action,
                ['Content-Type' => 'application/json', 'Accept' => 'application/json'],
                (string) json_encode($this->cred + $extra)
            );
            $j = json_decode($r->body, true);

            return [$r->status, is_array($j) ? $j : []];
        } catch (\Throwable) {
            return [0, []];
        }
    }

    /** @return array{state:string,name:?string} state: none | wait | off | connected | open */
    public function status(bool $fresh = false): array
    {
        if ($this->cred === null) {
            // wait = Schalter an, Schlüssel fehlt noch
            return ['state' => $this->waiting ? 'wait' : 'none', 'name' => null];
        }
        $c = $fresh ? null : ($this->get)(self::CACHE);
        if (is_array($c) && in_array($c['state'] ?? null, ['connected', 'open'], true)) {
            return ['state' => (string) $c['state'], 'name' => is_string($c['name'] ?? null) ? $c['name'] : null];
        }
        [$code, $j] = $this->call('status');
        $out = $code !== 200 ? ['state' => 'off', 'name' => null]
            : (($j['connected'] ?? false) === true ? ['state' => 'connected', 'name' => is_string($j['name'] ?? null) ? mb_substr($j['name'], 0, 80) : null] : ['state' => 'open', 'name' => null]);
        // offen nur 1 Min merken (nach dem Bestätigen soll gleich "Verbunden als" kommen), offline gar nicht
        if ($out['state'] !== 'off') {
            ($this->set)(self::CACHE, $out, $out['state'] === 'open' ? self::OPEN_TTL : self::CACHE_TTL);
        }

        return $out;
    }

    /** Domain-Nachweis + Einmal-Code > ['url'=>...] oder ['error'=>Text] */
    public function connect(): array
    {
        if ($this->cred === null) {
            return ['error' => $this->waiting ? AccountTexts::NEED_KEY : AccountTexts::NEED_REPORT];
        }
        // andere MGD-Plugins mitbestätigen, auch wenn das erste schon bestätigt ist (Fehlschlag blockiert hier nix)
        $done = $this->also !== [] ? $this->verify() : null;
        [$code, $j] = $this->call('code');
        if ($code === 409 && $done === null) {
            // Domain noch nicht bestätigt > Rückruf
            $done = $this->verify();
            if ($done) {
                [$code, $j] = $this->call('code');
            }
        }
        if ($code === 409) {
            return ['error' => AccountTexts::VERIFY_FAIL];
        }
        $one = (string) ($j['code'] ?? '');
        if ($code !== 200 || preg_match('/^[A-Za-z0-9_-]{43}$/D', $one) !== 1) {
            return ['error' => AccountTexts::FAIL];
        }
        ($this->del)(self::CACHE);

        // Code im Fragment > landet nicht in Logs
        return ['url' => self::BASE . '/app/verbinden#code=' . $one];
    }

    // Domain-Rückruf, "also" nur wenn vorhanden
    private function verify(): bool
    {
        [$c1, $ch] = $this->call('verify/start');
        $id = (string) ($ch['challenge_id'] ?? '');
        if ($c1 !== 200 || preg_match(self::ID_RE, $id) !== 1 || !is_string($ch['challenge'] ?? null)) {
            return false;
        }
        ($this->set)(self::VERIFY_PREFIX . $id, $ch['challenge'], self::VERIFY_TTL);
        [$c2, $v] = $this->call('verify/finish', ['challenge_id' => $id] + ($this->also !== [] ? ['also' => array_slice($this->also, 0, 30)] : []));
        ($this->del)(self::VERIFY_PREFIX . $id);

        return $c2 === 200 && ($v['verified'] ?? false) === true;
    }

    public function disconnect(): bool
    {
        if ($this->cred === null) {
            return false;
        }
        [$code] = $this->call('disconnect');
        ($this->del)(self::CACHE);

        return $code === 200;
    }

    /** Antwort für den Rückruf: nur ein gerade erzeugtes Prüfwort, sonst null (> 404) */
    public static function verifyAnswer(string $id, \Closure $get): ?array
    {
        if (preg_match(self::ID_RE, $id) !== 1) {
            return null;
        }
        try {
            $v = $get(self::VERIFY_PREFIX . $id);
        } catch (\Throwable) {
            return null;
        }

        return is_string($v) && $v !== '' ? ['mgd_verify' => $v] : null;
    }

    /** Zwischenspeicher als JSON-Text mit Ablauf (Shopware SystemConfig, JTL-Datei) */
    public static function pack(mixed $v, int $ttl, ?int $now = null): string
    {
        return (string) json_encode(['v' => $v, 'exp' => ($now ?? time()) + $ttl], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public static function unpack(mixed $raw, ?int $now = null): mixed
    {
        $d = is_string($raw) ? json_decode($raw, true, 4) : null;

        return is_array($d) && is_int($d['exp'] ?? null) && $d['exp'] >= ($now ?? time()) ? ($d['v'] ?? null) : null;
    }
}
