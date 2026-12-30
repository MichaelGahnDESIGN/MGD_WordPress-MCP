<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\License;

use Mgd\WordPressMcp\Kit\Install\{Store, Transport};
use Mgd\WordPressMcp\Kit\Support\Text;

// Aktueller Lizenzvertrag + Nutzungsbedingungen vom Server (Backoffice > Rechtstexte). Nur Text, nie Code
// 1 Tag Cache, 1 h Pause nach Fehler, danach letzter guter Stand. Wirft nie
final class LegalFeed
{
    public const URL = 'https://theme.michael-gahn.de/api/v1/lizenztexte.json';
    public const PAGE = 'https://theme.michael-gahn.de/lizenzen';
    // nur diese zwei zeigt der Hub, Adresse immer von hier und nie aus dem Feed
    public const KINDS = ['lizenzvertrag' => 'https://theme.michael-gahn.de/lizenzvertrag', 'nutzungsbedingungen' => 'https://theme.michael-gahn.de/nutzungsbedingungen'];
    public const TTL = 86400;
    public const PAUSE = 3600;
    public const MAX_BYTES = 1048576;
    public const MAX_TEXT = 200000;

    /** @var \Closure():int */
    private \Closure $clock;

    public function __construct(private readonly Transport $http, private readonly Store $store, ?\Closure $clock = null)
    {
        $this->clock = $clock ?? static fn (): int => time();
    }

    /** @return array{texts:list<array{title:string,version:int,date:string,url:string,body:string}>,checkedAt:int} checkedAt 0 = noch nie geladen */
    public function load(): array
    {
        try {
            $now = ($this->clock)();
            $st = $this->store->load();
            $at = (int) ($st['legal_at'] ?? 0);
            $has = is_array($st['legal_texts'] ?? null);
            if (!($has && $at <= $now && $now - $at < self::TTL) && (int) ($st['legal_pause'] ?? 0) <= $now) {
                $texts = $this->fetch();
                if ($texts !== null) {
                    $this->store->save(['legal_texts' => $texts, 'legal_at' => $now]);

                    return ['texts' => self::clean($texts), 'checkedAt' => $now];
                }
                $this->store->save(['legal_pause' => $now + self::PAUSE] + $st);
            }

            return ['texts' => $has ? self::clean($st['legal_texts']) : [], 'checkedAt' => $has ? $at : 0];
        } catch (\Throwable) {
            return ['texts' => [], 'checkedAt' => 0];
        }
    }

    /** @return list<array<mixed>>|null null = Feed unbrauchbar, alter Stand bleibt */
    private function fetch(): ?array
    {
        try {
            $r = $this->http->send('GET', self::URL, ['Accept' => 'application/json']);
        } catch (\Throwable) {
            return null;
        }
        if ($r->status !== 200 || $r->body === '' || strlen($r->body) > self::MAX_BYTES) {
            return null;
        }
        $feed = json_decode($r->body, true, 8);
        if (!is_array($feed) || ($feed['schema'] ?? null) !== 1 || !is_array($feed['texts'] ?? null)) {
            return null;
        }
        // Vorlagen (Lizenzdatei, Hinweise) braucht der Hub nicht > gar nicht erst speichern
        $keep = array_values(array_filter($feed['texts'], static fn (mixed $t): bool => is_array($t) && is_string($t['kind'] ?? null) && isset(self::KINDS[$t['kind']])));

        return self::clean($keep) === [] ? null : $keep;
    }

    /** @param array<mixed> $rows @return list<array{title:string,version:int,date:string,url:string,body:string}> */
    private static function clean(array $rows): array
    {
        $out = [];
        foreach ($rows as $t) {
            $kind = is_array($t) && is_string($t['kind'] ?? null) ? $t['kind'] : '';
            $version = is_array($t) ? ($t['version'] ?? null) : null;
            if (!isset(self::KINDS[$kind]) || isset($out[$kind]) || !is_int($version) || $version < 1 || !is_string($t['body'] ?? null) || strlen($t['body']) > self::MAX_TEXT) {
                continue;
            }
            $title = is_string($t['title'] ?? null) ? Text::plain($t['title'], 160) : '';
            $date = is_string($t['published_at'] ?? null) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $t['published_at'], $m) === 1 ? "$m[3].$m[2].$m[1]" : '';
            $out[$kind] = ['title' => $title !== '' ? $title : ucfirst($kind), 'version' => $version, 'date' => $date, 'url' => self::KINDS[$kind], 'body' => $t['body']];
        }

        return array_values($out);
    }
}
