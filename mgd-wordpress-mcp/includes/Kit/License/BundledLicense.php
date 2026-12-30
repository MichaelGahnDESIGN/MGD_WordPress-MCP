<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\License;

// Liest die Lizenzdatei aus dem installierten Paket. Die gilt für genau diese Version, egal was online steht
final class BundledLicense
{
    public const FILES = ['LICENSE', 'LICENSE.md', 'LICENSE.txt', 'license.txt'];
    public const NOTES = 'MGD-HINWEISE.md';
    public const MAX_BYTES = 102400;

    /** terms = Fassung des MGD-Lizenzvertrags, 0 = keine oder nicht lesbar @return array{type:string,terms:int,label:string,file:string,text:string,notes:string} type: mgd | gpl2 | gpl3 | other | none */
    public static function read(string $dir): array
    {
        $file = '';
        $text = '';
        foreach (self::FILES as $f) {
            $text = self::file($dir, $f);
            if ($text !== '') {
                $file = $f;
                break;
            }
        }
        $type = $text === '' ? 'none' : self::type($text);

        return ['type' => $type, 'terms' => $type === 'mgd' ? self::terms($text) : 0, 'label' => LegalTextsTexts::TYPES[$type], 'file' => $file, 'text' => $text, 'notes' => self::file($dir, self::NOTES)];
    }

    // vom Kit-Ordner hoch bis zum Plugin-Ordner (info.xml bei JTL, composer.json bei Shopware)
    public static function dirFrom(string $start, string $marker): string
    {
        $d = $start;
        for ($i = 0; $i < 7 && dirname($d) !== $d; $i++) {
            $d = dirname($d);
            if (is_file($d . '/' . $marker)) {
                return $d;
            }
        }

        return '';
    }

    private static function type(string $text): string
    {
        $head = substr($text, 0, 2000);
        if (preg_match('/GPL-([23])\.0-or-later|GNU GENERAL PUBLIC LICENSE\s+Version ([23])/i', $head, $m) === 1) {
            return ($m[1] !== '' ? $m[1] : $m[2]) === '3' ? 'gpl3' : 'gpl2';
        }

        return str_contains($head, 'MGD-Lizenzvertrag') ? 'mgd' : 'other';
    }

    // neu: "MGD-Lizenzvertrag, Fassung 4", alte Kurzfassung: "MGD-Lizenzvertrag (Kurzfassung), Version 1"
    private static function terms(string $text): int
    {
        return preg_match('/MGD-Lizenzvertrag(?: \(Kurzfassung\))?,\s+(?:Fassung|Version)\s+([1-9][0-9]{0,4})\b/u', substr($text, 0, 2000), $m) === 1 ? (int) $m[1] : 0;
    }

    private static function file(string $dir, string $name): string
    {
        $p = rtrim($dir, '/') . '/' . $name;
        if ($dir === '' || !is_file($p) || is_link($p) || (int) filesize($p) > self::MAX_BYTES) {
            return '';
        }
        $t = trim((string) file_get_contents($p));

        return preg_match('//u', $t) === 1 ? $t : '';
    }
}
