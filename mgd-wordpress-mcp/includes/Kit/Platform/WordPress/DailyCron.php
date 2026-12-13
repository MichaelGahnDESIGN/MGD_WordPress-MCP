<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Platform\WordPress;

use Mgd\WordPressMcp\Kit\Install\{CallbackStore, CurlTransport};
use Mgd\WordPressMcp\Kit\License\{DailyCheck, LicenseClient};

// Tagescheck per WP-Cron (Kit 1.25.0, kit-125-schnittstelle.md Abschnitt 3). Nur auf Wunsch des Plugins (opt-in)
// Einmal je 24 Stunden mit Versatz 0-60 Min, dazu einmal nach Aktivierung/Update. Sendet nur Domain + Schlüssel
final class DailyCron
{
    public const HOOK_PREFIX = 'mgd_kit_daily_';
    public const STATE_OPT_PREFIX = 'mgd_kit_integrity_';

    /**
     * Cron anmelden. $keys = fest eingebaute öffentliche Schlüssel kid => base64 (nie vom Server)
     * @param array<string,string> $keys
     */
    public static function register(string $product, string $platform, string $sku, string $version, string $pluginFile, LicenseClient $license, array $keys): ?DailyCheck
    {
        try {
            if (!$license->enabled() || preg_match(Setup::PRODUCT_RE, $product) !== 1) {
                return null;
            }
            $opt = self::STATE_OPT_PREFIX . str_replace('-', '_', $product);
            $state = new CallbackStore(
                static fn (): mixed => \get_option($opt, ''),
                static function (string $v) use ($opt): void {
                    \update_option($opt, $v, false);
                },
            );
            $check = new DailyCheck($license, $state, new CurlTransport('MGDKit/1.0 (' . $platform . ')'), $keys);
            // Dateien verändert > Pro aus, Free bleibt
            $license->withIntegrity(static fn (): bool => $check->filesChanged());
            $hook = self::HOOK_PREFIX . str_replace('-', '_', $product);
            $dir = \dirname($pluginFile);
            \add_action($hook, static function () use ($check, $sku, $version, $dir): void {
                $check->run($sku, $version, $dir);
            });
            if (!\wp_next_scheduled($hook)) {
                \wp_schedule_event(time() + DailyCheck::jitter(), 'daily', $hook);
            }

            return $check;
        } catch (\Throwable) {
            return null;
        }
    }

    /** beim Deaktivieren: Cron weg, Zustand bleibt (kein Löschen von Kundendaten) */
    public static function unregister(string $product): void
    {
        $hook = self::HOOK_PREFIX . str_replace('-', '_', $product);
        $ts = \wp_next_scheduled($hook);
        if ($ts !== false) {
            \wp_unschedule_event($ts, $hook);
        }
    }
}
