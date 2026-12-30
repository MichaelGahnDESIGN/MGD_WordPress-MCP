<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Support;

// Ordner gegen das Original aus einem geprüften ZIP tauschen (Kit 1.35), für WordPress-Themes, Shopware und JTL
// Erst komplett daneben entpacken, dann umbenennen. Klappt was nicht, bleibt der alte Ordner. Wirft nie
final class FolderReset
{
    public const MAX_BYTES = 209715200;
    public const MAX_FILES = 10000;
    private const STAGE = '.mgd-reset-';
    // darf der Kunde anpassen (gleiche Regel wie FreeIntegrity::scope), bleibt beim Zurücksetzen von Themes liegen
    public const CUSTOM_RE = '/^custom[^\/]*\.(css|js)$/i';

    /** Symlink oder Git-Checkout = Entwickler, da nix ersetzen */
    public static function replaceable(string $dir): bool
    {
        $dir = rtrim($dir, '/');

        return $dir !== '' && is_dir($dir) && !is_link($dir) && !file_exists($dir . '/.git') && is_writable($dir) && is_writable(dirname($dir));
    }

    /**
     * Alles unter $prefix im ZIP wird der neue Inhalt von $target
     * @param string $prefix z. B. "mgd-share/" oder "michatheme-v5/theme/michatheme-v5/"
     * @param bool $keepCustom custom*.css/js vom Kunden behalten (Themes/Templates)
     */
    public static function swap(string $zipFile, string $prefix, string $target, bool $keepCustom = false): bool
    {
        $target = rtrim($target, '/');
        $stage = '';
        $clean = true;
        try {
            if ($prefix === '' || !str_ends_with($prefix, '/') || !self::replaceable($target)) {
                return false;
            }
            $stage = dirname($target) . '/' . self::STAGE . bin2hex(random_bytes(6));
            if (!@mkdir($stage, 0755)) {
                $stage = '';

                return false;
            }
            if (!self::extract($zipFile, $prefix, $stage . '/new') || ($keepCustom && !self::carry($target, $stage . '/new'))) {
                return false;
            }
            @chmod($stage . '/new', (int) fileperms($target) & 0777);
            if (!@rename($target, $stage . '/old')) {
                return false;
            }
            if (!@rename($stage . '/new', $target)) {
                // zurück auf alt. Geht selbst das nicht, bleibt der alte Ordner im Zwischenordner liegen (nie löschen)
                $clean = @rename($stage . '/old', $target);

                return false;
            }
            self::freshCode($target);

            return true;
        } catch (\Throwable) {
            $clean = is_dir($target);

            return false;
        } finally {
            if ($stage !== '' && $clean) {
                self::remove($stage);
            }
        }
    }

    private static function extract(string $zipFile, string $prefix, string $to): bool
    {
        $z = new \ZipArchive();
        if (!is_file($zipFile) || $z->open($zipFile, \ZipArchive::RDONLY) !== true) {
            return false;
        }
        try {
            if ($z->numFiles > self::MAX_FILES) {
                return false;
            }
            $left = self::MAX_BYTES;
            $n = 0;
            for ($i = 0; $i < $z->numFiles; ++$i) {
                $name = (string) $z->getNameIndex($i);
                if (!str_starts_with($name, $prefix) || $name === $prefix) {
                    continue;
                }
                $rel = substr($name, strlen($prefix));
                if (!self::relOk($rel)) {
                    return false;
                }
                $file = $to . '/' . rtrim($rel, '/');
                $dir = str_ends_with($rel, '/') ? $file : dirname($file);
                if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
                    return false;
                }
                if (str_ends_with($rel, '/')) {
                    continue;
                }
                // selbst schreiben statt extractTo: keine Symlinks/Rechte aus dem ZIP, Zeitstempel neu (Smarty + OPcache merken es)
                $in = $z->getStream($name);
                $out = $in === false ? false : @fopen($file, 'xb');
                if ($in === false || $out === false) {
                    return false;
                }
                $size = stream_copy_to_stream($in, $out, $left + 1);
                $done = fclose($out);
                fclose($in);
                if ($size === false || !$done || $size !== (int) ($z->statIndex($i)['size'] ?? -1) || ($left -= $size) < 0) {
                    return false;
                }
                @chmod($file, 0644);
                ++$n;
            }

            return $n > 0;
        } finally {
            $z->close();
        }
    }

    private static function relOk(string $rel): bool
    {
        return $rel !== '' && !str_starts_with($rel, '/') && !str_contains($rel, '\\') && !str_contains($rel, "\0")
            && preg_match('#(^|/)\.{1,2}(/|$)#', $rel) !== 1 && !str_contains($rel, '//');
    }

    // eigene custom*.css/js in den neuen Ordner mitnehmen
    private static function carry(string $from, string $to): bool
    {
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($from, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->isLink() || !$f->isFile() || preg_match(self::CUSTOM_RE, $f->getFilename()) !== 1) {
                continue;
            }
            $dst = $to . '/' . ltrim(substr($f->getPathname(), strlen($from)), '/');
            if ((!is_dir(dirname($dst)) && !@mkdir(dirname($dst), 0755, true)) || !@copy($f->getPathname(), $dst)) {
                return false;
            }
        }

        return true;
    }

    // OPcache kennt sonst noch den alten Code
    private static function freshCode(string $dir): void
    {
        if (!function_exists('opcache_invalidate')) {
            return;
        }
        try {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $f) {
                if ($f->isFile() && $f->getExtension() === 'php') {
                    @opcache_invalidate($f->getPathname(), true);
                }
            }
        } catch (\Throwable) {
        }
    }

    // nur unser Zwischenordner, Symlinks nie folgen
    private static function remove(string $dir): void
    {
        if (!str_starts_with(basename($dir), self::STAGE) || is_link($dir) || !is_dir($dir)) {
            return;
        }
        try {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
            foreach ($it as $f) {
                $f->isDir() && !$f->isLink() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
            }
            @rmdir($dir);
        } catch (\Throwable) {
        }
    }
}
