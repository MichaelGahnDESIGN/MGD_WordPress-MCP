<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Support;

// ZIP-Sicherungen vor "Auf Originalzustand zurücksetzen" (Kit 1.35, vorher nur WordPress). Ein geschützter Ordner je Shop/Produkt
// Name: <slug>-<version>-<Ymd-His>.zip, mitgesicherte Themes: theme__<slug>-<version>-<Ymd-His>.zip (gleiche Zeit = gehört zusammen)
final class FolderBackup
{
    // mehr sichern wir nicht (Speicherplatz), dann bricht das Zurücksetzen vorher ab
    public const MAX_BYTES = 104857600;
    public const KEEP = 3;
    public const THEME = 'theme__';
    public const SLUG_RE = '/^[A-Za-z0-9_.-]{1,80}$/D';
    private const TAIL = '-([0-9.]*)-(\d{8}-\d{6})\.zip';

    public function __construct(private readonly string $dir)
    {
    }

    /** Ordner anlegen + sperren, null = geht nicht */
    public static function folder(string $dir): ?string
    {
        if (is_link($dir) || (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir))) {
            return null;
        }
        if (!is_file($dir . '/.htaccess')) {
            @file_put_contents($dir . '/.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
            @file_put_contents($dir . '/index.html', '');
        }

        return is_writable($dir) ? $dir : null;
    }

    public static function stamp(): string
    {
        return gmdate('Ymd-His');
    }

    /** ZIP vom Ordner, Einträge unter "<slug>/". Pfad oder null (zu groß, kein ZipArchive, nicht schreibbar) */
    public function create(string $source, string $slug, string $version, string $stamp, string $kind = ''): ?string
    {
        try {
            $src = realpath($source);
            if ($src === false || !is_dir($src) || !class_exists(\ZipArchive::class) || preg_match(self::SLUG_RE, $slug) !== 1 || !in_array($kind, ['', self::THEME], true)) {
                return null;
            }
            $file = $this->dir . '/' . $kind . $slug . '-' . preg_replace('/[^0-9.]/', '', $version) . '-' . $stamp . '.zip';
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
                if ($size > self::MAX_BYTES || !$z->addFile($f->getPathname(), $slug . '/' . ltrim(substr($f->getPathname(), strlen($src)), '/'))) {
                    $z->unchangeAll();
                    @$z->close();
                    @unlink($file);

                    return null;
                }
            }
            if (!@$z->close() || !is_file($file)) {
                return null;
            }
            @chmod($file, 0600);
            $this->prune($kind . $slug);

            return $file;
        } catch (\Throwable) {
            return null;
        }
    }

    /** neueste Sicherung @return array{file:string,time:int,version:string,stamp:string}|null */
    public function latest(string $slug): ?array
    {
        return preg_match(self::SLUG_RE, $slug) === 1 ? ($this->all($slug)[0] ?? null) : null;
    }

    /** mitgesicherte Themes vom gleichen Zurücksetzen @return list<array{file:string,slug:string}> */
    public function themes(string $stamp): array
    {
        $out = [];
        foreach (glob($this->dir . '/' . self::THEME . '*.zip') ?: [] as $f) {
            if (preg_match('/^' . self::THEME . '([A-Za-z0-9_.-]{1,80}?)' . self::TAIL . '$/D', basename($f), $m) === 1 && $m[3] === $stamp && is_file($f) && !is_link($f)) {
                $out[] = ['file' => $f, 'slug' => $m[1]];
            }
        }

        return $out;
    }

    /** nur Einträge unter "<slug>/", nie .. oder absolute Pfade */
    public static function safe(string $zipFile, string $slug): bool
    {
        if (!class_exists(\ZipArchive::class) || !is_file($zipFile)) {
            return false;
        }
        $z = new \ZipArchive();
        if ($z->open($zipFile) !== true) {
            return false;
        }
        $ok = $z->numFiles > 0;
        for ($i = 0; $ok && $i < $z->numFiles; $i++) {
            $n = (string) $z->getNameIndex($i);
            $ok = str_starts_with($n, $slug . '/') && preg_match('#(^|/)\.\.(/|$)#', $n) !== 1 && !str_contains($n, "\0") && !str_contains($n, '\\');
        }
        $z->close();

        return $ok;
    }

    // genau dieser Slug: "mgd-share" darf "mgd-share-pro-1.0.0-..." nicht treffen
    /** @return list<array{file:string,time:int,version:string,stamp:string}> neueste zuerst */
    private function all(string $name): array
    {
        $out = [];
        foreach (glob($this->dir . '/' . $name . '-*.zip') ?: [] as $f) {
            if (preg_match('/^' . preg_quote($name, '/') . self::TAIL . '$/D', basename($f), $m) === 1 && is_file($f) && !is_link($f)) {
                $out[] = ['file' => $f, 'time' => (int) filemtime($f), 'version' => $m[1], 'stamp' => $m[2]];
            }
        }
        usort($out, static fn (array $a, array $b): int => strcmp($b['stamp'], $a['stamp']));

        return $out;
    }

    private function prune(string $name): void
    {
        foreach (array_slice($this->all($name), self::KEEP) as $old) {
            @unlink($old['file']);
        }
    }
}
