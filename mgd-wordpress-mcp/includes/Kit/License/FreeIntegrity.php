<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\License;

use Mgd\WordPressMcp\Kit\Install\{Store, Transport};

// Manipulationsschutz für Themes + Gratis-Plugins (Kit 1.32): gleiche Liste wie bei Pro, nur ohne Lizenz
// Geholt wird nur die Liste (Produkt + Version), verglichen wird lokal. Nie abschalten. Der Befund bleibt im Shop: verändert = der Shop holt selbst keine automatischen Updates mehr. Die Liste wird nur geladen, wenn automatische Updates an sind
final class FreeIntegrity
{
    // öffentlicher Schlüssel der Plattform, fest eingebaut
    public const KEYS = ['b0e52763fa05333a' => 'tKS+FLEtNAzlu8Me1bce5Q604j8e7APywmWPZF5tGRo='];

    public const WARN = '%s: Originaldateien wurden verändert. Deshalb gibt es keine automatischen Updates und keinen Support. Das Produkt läuft weiter. Spielst du das Original wieder ein (in MGD Tools: „Auf Originalzustand zurücksetzen“), sind automatische Updates und Support wieder möglich. Eigene Änderungen an den Dateien gehen dabei verloren. Sichere sie vorher.';
    public const SUBJECT = '[%s] %s: Dateien weichen vom Original ab';
    public const BODY = "Hallo,\n\nder tägliche Check von %s auf %s hat Dateien gefunden, die nicht zum Original-Paket (Version %s) passen:\n\n%s\n\nEs wurde nichts abgeschaltet und nichts gelöscht, das Plugin läuft normal weiter. Automatische Updates und Support gibt es für diese Installation aber nicht, solange die Dateien abweichen.\nHast du die Dateien selbst angepasst, ist alles gut, diese Nachricht kommt dafür nur einmal. Wenn nicht, installiere bitte die Original-Version neu (in MGD Tools: „Auf Originalzustand zurücksetzen“). Deine Einstellungen bleiben dabei erhalten, eigene Änderungen an den Dateien gehen verloren. Sichere sie vorher.\n\nDiese Nachricht wurde von deinem eigenen Server verschickt. Das Ergebnis der Prüfung bleibt bei dir, das Plugin meldet es nicht an Michael Gahn DESIGN.\n";

    // Pro-Pakete haben ihren eigenen Check mit Lizenz
    public static function applies(string $product): bool
    {
        return preg_match(ChecksumList::SKU_RE, $product) === 1 && !str_ends_with($product, '-pro');
    }

    /**
     * Zu prüfende Ordner: das Plugin selbst + mitgelieferte Themes/Templates, die in gleicher Version installiert sind
     * $container = Unterordner im Plugin (theme, template-package), $liveRoot = wo der Shop sie hat, $versionFile = style.css / template.xml
     * @return list<array{dir:string,prefix:string}>
     */
    public static function targets(string $pluginDir, string $version, string $container = '', string $liveRoot = '', string $versionFile = ''): array
    {
        $out = [['dir' => rtrim($pluginDir, '/'), 'prefix' => '']];
        if ($container === '' || $liveRoot === '' || !is_dir($pluginDir . '/' . $container)) {
            return $out;
        }
        foreach (glob(rtrim($pluginDir, '/') . '/' . $container . '/*', GLOB_ONLYDIR) ?: [] as $sub) {
            $name = basename($sub);
            foreach (self::liveDirs($sub, rtrim($liveRoot, '/'), $versionFile) as $live) {
                if (count($out) < 3 && !is_link($live) && self::versionIn($live . '/' . $versionFile) === $version) {
                    $out[] = ['dir' => $live, 'prefix' => $container . '/' . $name . '/'];
                }
            }
        }

        return $out;
    }

    // Ordner im Shop: gleicher Name, bei WP Themes auch gleicher "Theme Name" (Ordner heißt je nach Installation anders)
    private static function liveDirs(string $bundled, string $liveRoot, string $versionFile): array
    {
        $same = $liveRoot . '/' . basename($bundled);
        $out = is_file($same . '/' . $versionFile) ? [$same] : [];
        if ($versionFile !== 'style.css') {
            return $out;
        }
        $title = self::themeName($bundled . '/style.css');
        foreach ($title === '' ? [] : (glob($liveRoot . '/*/style.css') ?: []) as $f) {
            $d = dirname($f);
            if (!in_array($d, $out, true) && self::themeName($f) === $title) {
                $out[] = $d;
            }
        }

        return $out;
    }

    private static function themeName(string $file): string
    {
        $head = (string) @file_get_contents($file, false, null, 0, 8192);

        return preg_match('#^[ \t/*]*Theme Name:\s*(.+)$#mi', $head, $m) === 1 ? trim($m[1]) : '';
    }

    public static function versionIn(string $file): string
    {
        $head = (string) @file_get_contents($file, false, null, 0, 8192);
        $re = str_ends_with($file, '.xml') ? '#<Version>\s*([0-9.]+)\s*</Version>#' : '#^[ \t/*]*Version:\s*([0-9.]+)#mi';

        return preg_match($re, $head, $m) === 1 ? $m[1] : '';
    }

    /**
     * Teil der Liste für einen Ordner. custom*.css/js darf der Shop anpassen
     * @param array<string,string> $files
     * @return array<string,string>
     */
    public static function scope(array $files, string $prefix): array
    {
        $out = [];
        foreach ($files as $path => $hash) {
            if ($prefix !== '' && !str_starts_with($path, $prefix)) {
                continue;
            }
            $rel = substr($path, strlen($prefix));
            if ($rel === '' || preg_match('/^custom[^\/]*\.(css|js)$/i', basename($rel)) === 1) {
                continue;
            }
            $out[$rel] = $hash;
        }

        return $out;
    }

    /**
     * Alle Ordner prüfen. $store fn(int $nr): Store = je Ordner ein eigener Zustand. Wirft nie
     * @param list<array{dir:string,prefix:string}> $targets
     * @param \Closure(int):Store $store
     * @return array{changed:list<string>,notify:bool}
     */
    public static function run(array $targets, string $sku, string $version, \Closure $store, ?Transport $http, ?array $keys = null): array
    {
        $changed = [];
        $notify = false;
        foreach ($targets as $i => $t) {
            try {
                // Git-Checkout = Entwickler, da nicht meckern
                if (file_exists($t['dir'] . '/.git')) {
                    continue;
                }
                $r = (new DailyCheck(null, $store($i), $http, $keys ?? self::KEYS))->run($sku, $version, $t['dir'], $t['prefix'], $targets[0]['dir']);
                $notify = $notify || $r['notify'];
                foreach ($r['changed'] as $f) {
                    $changed[] = $t['prefix'] . $f;
                }
            } catch (\Throwable) {
            }
        }

        return ['changed' => $changed, 'notify' => $notify];
    }

    /**
     * @param list<string> $changed
     * @return array{subject:string,body:string}
     */
    public static function message(string $name, string $site, string $version, array $changed): array
    {
        $list = implode("\n", array_map(static fn (string $f): string => '- ' . $f, array_slice($changed, 0, 20)));

        return ['subject' => sprintf(self::SUBJECT, $site, $name), 'body' => sprintf(self::BODY, $name, $site, $version, $list)];
    }
}
