<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Platform\WordPress;

// Sicherung eines Plugin-Ordners vor "Auf Originalzustand zurücksetzen" (Kit 1.33): ZIP in einem geschützten Uploads-Ordner
// Nur der Plugin-Ordner, nie Einstellungen oder Uploads. Rückweg: zip zurückspielen
final class PluginBackup
{
    public const OPT = 'mgd_kit_backup_dir';
    // mehr als das sichern wir nicht (Speicherplatz), dann bricht das Zurücksetzen vorher ab
    public const MAX_BYTES = 104857600;
    public const KEEP = 3;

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

    /** ZIP vom Plugin-Ordner. Pfad oder null (zu groß, kein ZipArchive, nicht schreibbar) */
    public static function create(string $pluginDir, string $slug, string $version): ?string
    {
        try {
            $dir = self::dir();
            $src = realpath($pluginDir);
            if ($dir === null || $src === false || !is_dir($src) || !class_exists(\ZipArchive::class) || preg_match('/^[A-Za-z0-9_.-]{1,80}$/D', $slug) !== 1) {
                return null;
            }
            $file = $dir . '/' . $slug . '-' . preg_replace('/[^0-9.]/', '', $version) . '-' . gmdate('Ymd-His') . '.zip';
            $z = new \ZipArchive();
            if ($z->open($file, \ZipArchive::CREATE | \ZipArchive::EXCL) !== true) {
                return null;
            }
            $size = 0;
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($src, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if ($f->isLink() || !$f->isFile()) {
                    continue;
                }
                $size += (int) $f->getSize();
                if ($size > self::MAX_BYTES) {
                    $z->close();
                    @unlink($file);

                    return null;
                }
                $z->addFile($f->getPathname(), $slug . '/' . ltrim(substr($f->getPathname(), strlen($src)), '/'));
            }
            if (!$z->close() || !is_file($file)) {
                return null;
            }
            self::prune($slug);

            return $file;
        } catch (\Throwable) {
            return null;
        }
    }

    /** neueste Sicherung zu einem Plugin-Ordner @return array{file:string,time:int}|null */
    public static function latest(string $slug): ?array
    {
        $dir = self::dir();
        if ($dir === null || preg_match('/^[A-Za-z0-9_.-]{1,80}$/D', $slug) !== 1) {
            return null;
        }
        $best = null;
        foreach (glob($dir . '/' . $slug . '-*.zip') ?: [] as $f) {
            if (is_file($f) && !is_link($f) && ($best === null || filemtime($f) >= $best['time'])) {
                $best = ['file' => $f, 'time' => (int) filemtime($f)];
            }
        }

        return $best;
    }

    private static function prune(string $slug): void
    {
        $dir = self::dir();
        $all = $dir === null ? [] : (glob($dir . '/' . $slug . '-*.zip') ?: []);
        usort($all, static fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));
        foreach (array_slice($all, self::KEEP) as $old) {
            @unlink($old);
        }
    }

    /** nur Einträge unter "<slug>/", nie .. oder absolute Pfade */
    public static function safe(string $zipFile, string $slug): bool
    {
        if (!class_exists(\ZipArchive::class)) {
            return false;
        }
        $z = new \ZipArchive();
        if ($z->open($zipFile) !== true) {
            return false;
        }
        $ok = $z->numFiles > 0;
        for ($i = 0; $ok && $i < $z->numFiles; $i++) {
            $n = (string) $z->getNameIndex($i);
            $ok = str_starts_with($n, $slug . '/') && !str_contains($n, '..') && !str_contains($n, "\0") && !str_contains($n, '\\');
        }
        $z->close();

        return $ok;
    }
}
