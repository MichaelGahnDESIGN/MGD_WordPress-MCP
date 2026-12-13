<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Platform\WordPress;

use Mgd\WordPressMcp\Kit\Config\ConfigTexts as T;
use Mgd\WordPressMcp\Kit\Support\Text;

// HTML der Konfig-Seite (rein, ohne WordPress-Aufrufe). Schwarz/Weiß/Rot kommt aus dem Kit-Design, hier keine eigenen Farben
final class ConfigView
{
    /**
     * @param array{product:string,name:string,exportUrl:string,importAction:string,applyAction:string,rollbackAction:string,nonce:string,snapshots:list<array<string,mixed>>,preview:?array<string,mixed>} $p
     */
    public static function section(array $p): string
    {
        $id = 'mgd-cfg-' . $p['product'];
        $h = '<section class="mgd-kit-section mgd-ui-card" aria-labelledby="' . $id . '"><h2 id="' . $id . '">' . Text::e($p['name']) . '</h2>';
        $h .= '<h3>' . Text::e(T::EXPORT) . '</h3><p>' . Text::e(T::EXPORT_HINT) . '</p>'
            . '<p><a class="button mgd-ui-btn mgd-ui-btn--light" href="' . Text::e($p['exportUrl']) . '">' . Text::e(T::EXPORT) . '</a></p>';
        $h .= '<h3>' . Text::e(T::IMPORT) . '</h3><p>' . Text::e(T::IMPORT_HINT) . '</p>'
            . '<form method="post" enctype="multipart/form-data" action="' . Text::e($p['importAction']) . '">' . $p['nonce']
            . '<p><label for="' . $id . '-file">' . Text::e(T::IMPORT_FILE) . '</label><br><input type="file" id="' . $id . '-file" name="mgd_config_file" accept=".json,application/json" required></p>'
            . '<p><button type="submit" class="button mgd-ui-btn mgd-ui-btn--light">' . Text::e(T::IMPORT_CHECK) . '</button></p></form>';
        if ($p['preview'] !== null) {
            $h .= self::preview($p, $id);
        }

        return $h . self::snapshots($p, $id) . '</section>';
    }

    private static function preview(array $p, string $id): string
    {
        $pv = $p['preview'];
        $h = '<div class="mgd-cfg-preview"><h3>' . Text::e(T::PREVIEW) . '</h3>';
        if (($pv['sameSchema'] ?? true) === false) {
            $h .= '<p class="mgd-tools-note" role="status">' . Text::e(T::OTHER_SCHEMA) . '</p>';
        }
        if (($pv['locked'] ?? []) !== []) {
            $h .= '<p class="mgd-tools-note" role="status">' . Text::e(sprintf(T::LOCKED, implode(', ', array_map('strval', $pv['locked'])))) . '</p>';
        }
        if (($pv['changes'] ?? []) === []) {
            return $h . '<p>' . Text::e(T::NO_CHANGES) . '</p></div>';
        }
        $h .= '<form method="post" action="' . Text::e($p['applyAction']) . '">' . $p['nonce']
            . '<table class="widefat striped"><caption class="screen-reader-text">' . Text::e(T::PREVIEW) . '</caption><thead><tr>'
            . '<th scope="col">' . Text::e(T::COL_OPTION) . '</th><th scope="col">' . Text::e(T::COL_OLD) . '</th><th scope="col">' . Text::e(T::COL_NEW) . '</th><th scope="col">' . Text::e(T::COL_TAKE) . '</th></tr></thead><tbody>';
        foreach ($pv['changes'] as $i => $c) {
            $cid = $id . '-c' . $i;
            $h .= '<tr><th scope="row">' . Text::e((string) $c['id']) . '</th><td>' . Text::e(self::show($c['old'])) . '</td><td>' . Text::e(self::show($c['new'])) . '</td>'
                . '<td><input type="checkbox" id="' . $cid . '" name="fields[]" value="' . Text::e((string) $c['id']) . '" checked> <label for="' . $cid . '" class="screen-reader-text">' . Text::e(T::COL_TAKE . ': ' . $c['id']) . '</label></td></tr>';
        }
        $h .= '</tbody></table><p><button type="submit" class="button mgd-ui-btn mgd-ui-btn--light" name="mgd_config_do" value="apply">' . Text::e(T::APPLY) . '</button> '
            . '<button type="submit" class="button" name="mgd_config_do" value="cancel">' . Text::e(T::CANCEL) . '</button></p></form></div>';

        return $h;
    }

    private static function snapshots(array $p, string $id): string
    {
        $h = '<h3>' . Text::e(T::SNAPSHOTS) . '</h3><p>' . Text::e(T::SNAPSHOTS_HINT) . '</p>';
        if ($p['snapshots'] === []) {
            return $h . '<p>' . Text::e(T::SNAPSHOTS_NONE) . '</p>';
        }
        $h .= '<form method="post" action="' . Text::e($p['rollbackAction']) . '">' . $p['nonce'] . '<ul>';
        foreach (array_reverse($p['snapshots']) as $s) {
            $n = count((array) ($s['before'] ?? [])) + count((array) ($s['unset'] ?? []));
            $h .= '<li><button type="submit" class="button" name="snapshot" value="' . Text::e((string) $s['id']) . '">' . Text::e(T::RESTORE) . '</button> '
                . Text::e((string) ($s['at'] ?? '')) . ' (' . Text::e((string) ($s['why'] ?? '')) . ', ' . $n . ')</li>';
        }

        return $h . '</ul></form>';
    }

    private static function show(mixed $v): string
    {
        if (is_bool($v)) {
            return $v ? T::BOOL_ON : T::BOOL_OFF;
        }
        $s = (string) $v;

        return $s === '' ? T::EMPTY : mb_substr($s, 0, 120);
    }
}
