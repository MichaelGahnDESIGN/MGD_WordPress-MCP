<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\License;

use Mgd\WordPressMcp\Kit\Support\Text;

// HTML für "Lizenztexte", gleich in WordPress und JTL. Alles escaped, Texte kommen nie als HTML raus
final class LegalTextsView
{
    /** @param list<array{name:string,version:string,dir:string}> $plugins installierte Plugins mit Ordner */
    public static function html(array $plugins, ?LegalFeed $feed): string
    {
        $out = '<p>' . Text::e(LegalTextsTexts::INTRO) . '</p><h3>' . Text::e(LegalTextsTexts::INSTALLED) . '</h3><ul class="mgd-kit-legal">';
        foreach ($plugins as $p) {
            $l = BundledLicense::read($p['dir']);
            $out .= '<li><strong>' . Text::e(trim($p['name'] . ' ' . $p['version'])) . '</strong>: ' . Text::e($l['label'])
                . ($l['type'] === 'none' ? '<br>' . Text::e(LegalTextsTexts::NONE) : self::fold($l['file'], $p['name'], $l['text']))
                . ($l['notes'] !== '' ? self::fold(LegalTextsTexts::NOTES, $p['name'], $l['notes']) : '') . '</li>';
        }
        $out .= '</ul><h3>' . Text::e(LegalTextsTexts::CURRENT) . '</h3>';
        $texts = $feed?->load()['texts'] ?? [];
        if ($texts === []) {
            $out .= '<p>' . Text::e(LegalTextsTexts::OFFLINE) . '</p><ul class="mgd-kit-legal">';
            foreach (LegalFeed::KINDS as $kind => $url) {
                $out .= '<li>' . self::link($url, ucfirst($kind)) . '</li>';
            }
        } else {
            $out .= '<ul class="mgd-kit-legal">';
            foreach ($texts as $t) {
                $out .= '<li><strong>' . Text::e($t['title']) . '</strong> (' . Text::e(LegalTextsTexts::version($t)) . ') ' . self::link($t['url'], LegalTextsTexts::OPEN, $t['title']) . self::fold(LegalTextsTexts::SHOW, $t['title'], $t['body']) . '</li>';
            }
        }

        return $out . '</ul><p>' . self::link(LegalFeed::PAGE, LegalTextsTexts::ALL) . '</p>';
    }

    private static function fold(string $label, string $about, string $text): string
    {
        // langer Text: eigener Scrollbereich, per Tastatur erreichbar
        return '<details class="mgd-kit-fold"><summary>' . Text::e($label) . '</summary><pre tabindex="0" role="region" aria-label="' . Text::e($label . ': ' . $about) . '" style="white-space:pre-wrap;overflow-wrap:anywhere;max-height:24em;overflow:auto">' . Text::e($text) . '</pre></details>';
    }

    private static function link(string $url, string $label, string $about = ''): string
    {
        return '<a href="' . Text::e($url) . '" target="_blank" rel="noopener noreferrer"' . ($about !== '' ? ' aria-label="' . Text::e($label . ': ' . $about) . '"' : '') . '>' . Text::e($label) . '</a>';
    }
}
