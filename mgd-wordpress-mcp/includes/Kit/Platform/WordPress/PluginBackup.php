<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Platform\WordPress;

use Mgd\WordPressMcp\Kit\Support\FolderBackup;

// Sicherung eines Plugin-Ordners vor "Auf Originalzustand zurücksetzen" (Kit 1.33): ZIP in einem geschützten Uploads-Ordner
// Nur Plugin-Ordner + mitgeliefertes Theme (Kit 1.35), nie Einstellungen oder Uploads. ZIP-Teil steckt in Support/FolderBackup
final class PluginBackup
{
    public const OPT = 'mgd_kit_backup_dir';

    /** Ordner anlegen (Zufallsname, .htaccess + index.html), null = nicht möglich */
    public static function dir(): ?string
    {
        try {
            $u = \wp_upload_dir(null, false);
            $base = is_array($u) && is_string($u['basedir'] ?? null) ? rtrim($u['basedir'], '/') : '';
            if ($base === '' || !is_dir($base) || !is_writable($base)) {
                return null;
            }
            $name = (string) \get_option(self::OPT, '');
            if (preg_match('/^mgd-backups-[a-f0-9]{16}$/D', $name) !== 1) {
                $name = 'mgd-backups-' . bin2hex(random_bytes(8));
                \update_option(self::OPT, $name, false);
            }
            $dir = $base . '/' . $name;
            if (!is_dir($dir)) {
                if (!@mkdir($dir, 0755, true) && !is_dir($dir)) {
                    return null;
                }
                @file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
                @file_put_contents($dir . '/index.html', '');
            }

            return $dir;
        } catch (\Throwable) {
            return null;
        }
    }

    /** ZIP vom Plugin-Ordner (oder Theme, $kind = FolderBackup::THEME). Pfad oder null */
    public static function create(string $dir, string $slug, string $version, string $stamp = '', string $kind = ''): ?string
    {
        return self::store()?->create($dir, $slug, $version, $stamp !== '' ? $stamp : FolderBackup::stamp(), $kind);
    }

    /** neueste Sicherung zu einem Plugin-Ordner @return array{file:string,time:int,version:string,stamp:string}|null */
    public static function latest(string $slug): ?array
    {
        return self::store()?->latest($slug);
    }

    /** Themes, die beim gleichen Zurücksetzen gesichert wurden @return list<array{file:string,slug:string}> */
    public static function themes(string $stamp): array
    {
        return self::store()?->themes($stamp) ?? [];
    }

    public static function safe(string $zipFile, string $slug): bool
    {
        return FolderBackup::safe($zipFile, $slug);
    }

    private static function store(): ?FolderBackup
    {
        $dir = self::dir();

        return $dir === null ? null : new FolderBackup($dir);
    }
}
