<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Account;

// Konto verbinden: Zwischenspeicher als Dateien (JTL: Cache + Prüfwort, Shopware: nur Prüfwort)
// Prüfwort shopweit (JTL templates_c/mgd_kit_verify, Shopware var/mgd-kit/verify) > jedes MGD-Plugin kann antworten
// Shopware-SystemConfig wäre mit cache.invalidation.delay evtl zu spät sichtbar (Befund Review)
final class AccountFiles
{
    public const VERIFY_FOLDER = 'mgd_kit_verify';

    public function __construct(private readonly string $dataDir, private readonly string $verifyDir)
    {
    }

    public function file(string $n): string
    {
        if (str_starts_with($n, Account::VERIFY_PREFIX)) {
            $id = substr($n, strlen(Account::VERIFY_PREFIX));

            return preg_match(Account::ID_RE, $id) === 1 ? rtrim($this->verifyDir, '/') . '/' . $id . '.json' : '';
        }

        return rtrim($this->dataDir, '/') . '/kit-account.json';
    }

    public function get(string $n): mixed
    {
        $f = $this->file($n);

        return $f !== '' && is_file($f) && !is_link($f) ? Account::unpack((string) @file_get_contents($f)) : null;
    }

    public function set(string $n, mixed $v, int $ttl): void
    {
        $f = $this->file($n);
        if ($f === '') {
            return;
        }
        $d = dirname($f);
        if (!is_dir($d) && !@mkdir($d, 0700, true) && !is_dir($d)) {
            return;
        }
        // nie über eine Verknüpfung schreiben (Befund Review)
        if (is_link($f) || is_link($d)) {
            return;
        }
        @file_put_contents($f, Account::pack($v, $ttl), LOCK_EX);
        @chmod($f, 0600);
    }

    public function del(string $n): void
    {
        $f = $this->file($n);
        if ($f !== '' && (is_file($f) || is_link($f))) {
            @unlink($f);
        }
    }

    public function account(?array $cred, ?\Mgd\WordPressMcp\Kit\License\HttpPost $http = null, string $agent = 'MGDKit/1.0 (jtl5)', bool $waiting = false): Account
    {
        return new Account($cred, $this->get(...), $this->set(...), $this->del(...), $http, $agent, $waiting);
    }

    /**
     * Frontend /?mgd_verify=<id>: Antwort als JSON oder null (dann normal weiter, ein anderes Plugin oder 404)
     * @return string|null JSON-Text
     */
    public static function answer(array $get, string $verifyDir): ?string
    {
        $id = $get['mgd_verify'] ?? null;
        if (!is_string($id) || preg_match(Account::ID_RE, $id) !== 1 || $verifyDir === '') {
            return null;
        }
        $files = new self('', $verifyDir);
        $a = Account::verifyAnswer($id, $files->get(...));

        return $a !== null ? (string) json_encode($a, JSON_UNESCAPED_SLASHES) : null;
    }
}
