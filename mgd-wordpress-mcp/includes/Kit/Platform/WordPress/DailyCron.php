<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Platform\WordPress;

use Mgd\WordPressMcp\Kit\Install\{CallbackStore, CurlTransport};
use Mgd\WordPressMcp\Kit\License\{CustomPackage, DailyCheck, FreeIntegrity, LicenseClient, LicenseTexts};
use Mgd\WordPressMcp\Kit\License\ChecksumList;
use Mgd\WordPressMcp\Kit\Support\Text;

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
            // Dateien verändert > nur warnen (Kit 1.29), Pro bleibt an
            $license->withIntegrity(static fn (): bool => $check->filesChanged());
            // Befund bleibt hier: verändert = keine automatischen Updates, siehe InstallClient::blocked()
            \Mgd\WordPressMcp\Kit\Install\LocalCheck::provide($product, static fn (string $v): ?array => DailyCheck::reportIn($state, $v, time()),
                static fn (string $v): bool => CustomPackage::held(\dirname($pluginFile), $sku, $v, $keys));
            $hook = self::HOOK_PREFIX . str_replace('-', '_', $product);
            $dir = \dirname($pluginFile);
            $name = self::name($pluginFile, $product);
            \add_action($hook, static function () use ($check, $sku, $version, $dir, $name): void {
                $r = $check->run($sku, $version, $dir);
                if ($r['notify']) {
                    self::mail($name, $version, $r['changed']);
                }
            });
            // Hinweis in der Plugin-Liste unter dem Plugin, nur für Admins (kein Dauer-Banner)
            \add_action('after_plugin_row_' . \plugin_basename($pluginFile), static function () use ($check, $name): void {
                if ($check->filesChanged() && \current_user_can('manage_options')) {
                    echo self::row($name);
                }
            });
            if (!\wp_next_scheduled($hook)) {
                \wp_schedule_event(time() + DailyCheck::jitter(), 'daily', $hook);
            }

            return $check;
        } catch (\Throwable) {
            return null;
        }
    }

    /** @var array<string,true> */
    private static array $free = [];

    /**
     * Themes + Gratis-Plugins (Kit 1.32): meldet Setup::boot() von selbst an, keine Lizenz nötig
     * Liegt im Plugin ein theme/<name> (MichaTheme), wird das installierte Theme gleicher Version mitgeprüft
     */
    public static function free(string $product, string $platform, string $version, string $pluginFile): void
    {
        try {
            if (isset(self::$free[$product]) || !FreeIntegrity::applies($product) || preg_match(ChecksumList::VERSION_RE, $version) !== 1
                || !function_exists('add_action') || !function_exists('wp_next_scheduled')) {
                return;
            }
            self::$free[$product] = true;
            $opt = self::STATE_OPT_PREFIX . str_replace('-', '_', $product);
            $key = static fn (int $i): string => $i === 0 ? $opt : $opt . '__' . $i;
            $store = static fn (int $i): CallbackStore => new CallbackStore(
                static fn (): mixed => \get_option($key($i), ''),
                static function (string $v) use ($key, $i): void {
                    \update_option($key($i), $v, false);
                },
            );
            \Mgd\WordPressMcp\Kit\Install\LocalCheck::provide($product, static fn (string $v): ?array => DailyCheck::reportAll([$store(0), $store(1), $store(2)], $v, time()),
                static fn (string $v): bool => CustomPackage::held(\dirname($pluginFile), $product, $v));
            $dir = \dirname($pluginFile);
            $hook = self::HOOK_PREFIX . str_replace('-', '_', $product);
            $targets = static fn (): array => FreeIntegrity::targets($dir, $version, 'theme', function_exists('get_theme_root') ? (string) \get_theme_root() : '', 'style.css');
            \add_action($hook, static function () use ($targets, $product, $platform, $version, $store, $pluginFile): void {
                // Liste nur mit eingeschalteten automatischen Updates laden, sonst nur mit schon vorhandener Liste vergleichen
                $on = \Mgd\WordPressMcp\Kit\Install\Platform\WordPress::client($product, $platform, $version)?->isEnabled() === true;
                $r = FreeIntegrity::run($targets(), $product, $version, $store, $on ? new CurlTransport('MGDKit/1.0 (' . $platform . ')') : null);
                if ($r['notify']) {
                    self::freeMail(self::name($pluginFile, $product), $version, $r['changed']);
                }
            });
            \add_action('after_plugin_row_' . \plugin_basename($pluginFile), static function () use ($targets, $store, $version, $pluginFile, $product): void {
                if (!\current_user_can('manage_options')) {
                    return;
                }
                foreach (array_keys($targets()) as $i) {
                    $s = $store($i)->load();
                    if (DailyCheck::changedIn($store($i)) && ($s['version'] ?? '') === $version) {
                        echo self::row(self::name($pluginFile, $product), FreeIntegrity::WARN);

                        return;
                    }
                }
            });
            \add_action('init', static function () use ($hook): void {
                if (!\wp_next_scheduled($hook)) {
                    \wp_schedule_event(time() + DailyCheck::jitter(), 'daily', $hook);
                }
            });
        } catch (\Throwable) {
        }
    }

    /** @param list<string> $changed */
    private static function freeMail(string $name, string $version, array $changed): void
    {
        try {
            $to = (string) \get_option('admin_email', '');
            if (!\is_email($to)) {
                return;
            }
            $m = FreeIntegrity::message($name, (string) \wp_parse_url((string) \home_url(), PHP_URL_HOST), $version, $changed);
            \wp_mail($to, $m['subject'], $m['body']);
        } catch (\Throwable) {
        }
    }

    /** nach dem Zurücksetzen: Befund für Plugin + Themes vergessen, Prüfung läuft beim nächsten Cron neu */
    public static function forget(string $product): void
    {
        $opt = self::STATE_OPT_PREFIX . str_replace('-', '_', $product);
        foreach ([$opt, $opt . '__1', $opt . '__2'] as $key) {
            DailyCheck::forget(new CallbackStore(
                static fn (): mixed => \get_option($key, ''),
                static function (string $v) use ($key): void {
                    \update_option($key, $v, false);
                },
            ));
        }
    }

    // nur Tests
    public static function forgetFree(): void
    {
        self::$free = [];
    }

    /** Zeile in der Plugin-Liste, testbar */
    public static function row(string $name, string $text = LicenseTexts::INTEGRITY_WARN): string
    {
        return '<tr class="plugin-update-tr active mgd-kit-integrity"><td colspan="4" class="plugin-update colspanchange"><div class="notice inline notice-warning notice-alt"><p>'
            . Text::e(sprintf($text, $name)) . '</p></div></td></tr>';
    }

    /**
     * Mail an die Admin-Adresse der Website (wp_mail, bleibt beim Kunden). Gibt Betreff + Text zurück, testbar
     * @param list<string> $changed
     * @return array{to:string,subject:string,body:string}|null
     */
    public static function mail(string $name, string $version, array $changed, bool $send = true): ?array
    {
        try {
            $to = (string) \get_option('admin_email', '');
            if (!\is_email($to)) {
                return null;
            }
            $site = (string) \wp_parse_url((string) \home_url(), PHP_URL_HOST);
            $list = implode("\n", array_map(static fn (string $f): string => '- ' . $f, array_slice($changed, 0, 20)));
            $m = [
                'to' => $to,
                'subject' => sprintf(LicenseTexts::INTEGRITY_MAIL_SUBJECT, $site, $name),
                'body' => sprintf(LicenseTexts::INTEGRITY_MAIL_BODY, $name, $site, $version, $list),
            ];
            if ($send) {
                \wp_mail($m['to'], $m['subject'], $m['body']);
            }

            return $m;
        } catch (\Throwable) {
            return null;
        }
    }

    private static function name(string $pluginFile, string $product): string
    {
        try {
            $n = \get_file_data($pluginFile, ['n' => 'Plugin Name'])['n'] ?? '';

            return is_string($n) && $n !== '' ? $n : $product;
        } catch (\Throwable) {
            return $product;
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
