<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Platform\WordPress;

use Mgd\WordPressMcp\Kit\Catalog\Recommendations;
use Mgd\WordPressMcp\Kit\Support\Text;

// eine Karte Weitere Plugins + Inhalt fürn Details-Dialog (template, kein Skript)
final class CatalogCard
{
    /** @param array<string,mixed> $it von RecommendationsView::prepare() */
    public static function html(array $it, string $uid, array $ctx): string
    {
        $slug = (string) $it['slug'];
        $name = (string) $it['name'];
        $did = $uid . '-d-' . $slug;
        $features = array_slice((array) $it['features'], 0, 3);
        $tags = is_array($it['tags'] ?? null) ? $it['tags'] : [];
        // Suche findet auch Tags, data-tags fürs Filtern (klein, mit | getrennt)
        $search = $name . ' ' . $it['description'] . ' ' . $it['category'] . ' ' . implode(' ', $features) . ' ' . implode(' ', $tags);
        $tagAttr = implode('|', array_map(static fn (string $t): string => mb_strtolower($t), $tags));
        $accent = is_string($it['accent']) ? ' style="--mgd-kit-cat-accent:' . Text::e($it['accent']) . '"' : '';
        $li = '';
        foreach ($features as $f) {
            $li .= '<li>' . Text::e((string) $f) . '</li>';
        }
        $bg = '';
        if ($it['image'] !== '') {
            $alt = (string) $it['imageAlt'];
            $bg = '<img class="mgd-kit-catalog__card-background" src="' . Text::e((string) $it['image']) . '" width="1080" height="360" alt="' . Text::e($alt) . '"'
                . ($alt === '' ? ' aria-hidden="true"' : '') . ' loading="lazy" decoding="async">';
        }

        return '<article class="mgd-kit-catalog__card" data-card' . $accent . ' data-category="' . Text::e((string) $it['category']) . '" data-state="' . Text::e((string) $it['state'])
            . '" data-tier="' . Text::e((string) $it['tier']) . '" data-tags="' . Text::e($tagAttr) . '" data-search="' . Text::e($search) . '">'
            . '<div class="mgd-kit-catalog__card-art">' . $bg
            . '<span class="mgd-kit-catalog__category">' . Text::e((string) $it['category']) . '</span>'
            . RecommendationsView::icon($it, 'mgd-kit-catalog__card-icon', 78)
            . ($it['version'] !== '' ? '<span class="mgd-kit-catalog__version">v' . Text::e((string) $it['version']) . '</span>' : '')
            . '</div><div class="mgd-kit-catalog__card-body"><div class="mgd-kit-catalog__card-heading"><h4>' . Text::e($name) . '</h4>'
            . '<span class="mgd-kit-catalog__price">' . Text::e(Recommendations::priceLabel($it)) . '</span></div>'
            . '<p class="mgd-kit-catalog__description">' . Text::e((string) $it['description']) . '</p>'
            . ($li !== '' ? '<ul class="mgd-kit-catalog__features">' . $li . '</ul>' : '')
            . self::status($it)
            . Recommendations::pills($it)
            . self::license($it, $ctx)
            . '<div class="mgd-kit-catalog__actions"><a class="mgd-kit-catalog__details" href="' . Text::e((string) $it['url']) . '" target="_blank" rel="noopener noreferrer" data-details="' . Text::e($did) . '" data-title="' . Text::e($name)
            . '" aria-label="' . Text::e('Details zu ' . $name) . '">Details <span aria-hidden="true">↗</span></a>' . self::action($it, $ctx) . '</div></div>'
            . '<template id="' . Text::e($did) . '"><p>' . Text::e((string) $it['description']) . '</p>' . ($li !== '' ? '<ul>' . $li . '</ul>' : '')
            . '<p>' . self::note($it) . '</p>'
            . '<a class="mgd-kit-catalog__button" href="' . Text::e((string) $it['url']) . '" target="_blank" rel="noopener noreferrer">Mehr erfahren <span class="screen-reader-text">(neuer Tab)</span></a></template>'
            . '</article>';
    }

    private static function note(array $it): string
    {
        if (($it['kind'] ?? 'plugin') === 'theme') {
            return 'Theme für deinen Shop. Installieren und Aktivieren geht unter Design > Themes.';
        }

        return ($it['tier'] === 'free' ? 'Kostenlos erhältlich.' : 'Kostenpflichtige Erweiterung. Informationen und Konditionen findest du beim Anbieter.') . ' Installation und Aktivierung bleiben getrennte Schritte.';
    }

    private static function status(array $it): string
    {
        $theme = ($it['kind'] ?? 'plugin') === 'theme';
        $label = $it['state'] === 'update' ? 'Update verfügbar' : ($it['active'] ? ($theme ? 'Aktives Theme' : 'Aktiv') : ($it['installed'] ? ($theme ? 'Installiert, nicht aktiv' : 'Installiert, inaktiv') : 'Für deine Website'));

        return '<div class="mgd-kit-catalog__card-status"><span class="mgd-kit-catalog__status mgd-kit-catalog__status--' . Text::e((string) $it['state']) . '">' . $label . '</span>'
            . ($it['installedVersion'] !== '' ? '<span>v' . Text::e(ltrim((string) $it['installedVersion'], 'vV')) . ' installiert</span>' : '') . '</div>';
    }

    // Lizenz nur bei installierten Plugins + wenn die zentrale Lizenz mitgegeben wurde
    private static function license(array $it, array $ctx): string
    {
        $state = $ctx['license'] ?? null;
        // Theme hat eigenen Lizenzcode (Reiter Lizenzen im Theme)
        if (!$it['installed'] || !is_array($state) || ($it['kind'] ?? 'plugin') === 'theme') {
            return '';
        }
        $file = (string) ($it['file'] ?? '');
        // Pro-Berechtigungen meldet nur ein aktives Plugin selbst > inaktiv = keine Angabe statt falschem "Keine Pro-Version"
        $pro = is_array($ctx['pro'] ?? null) && is_array($ctx['pro'][$file] ?? null) ? $ctx['pro'][$file] : null;
        if ($pro === null) {
            return '';
        }

        return '<div class="mgd-kit-catalog__card-license">' . LicenseBadge::html(LicenseBadge::of(array_values($pro), $state, (int) ($ctx['licenseEnd'] ?? 0))) . '</div>';
    }

    public const INACTIVE_UPDATE = 'Update verfügbar. Zum Aktualisieren das Plugin zuerst aktivieren.';

    // Aktualisieren > Verwalten > Ansehen (bezahlt / kein Recht) > Installieren > später
    private static function action(array $it, array $ctx): string
    {
        $nonce = ($ctx['nonce'] ?? null) instanceof \Closure ? $ctx['nonce'] : null;
        $product = (string) ($ctx['product'] ?? '');
        $name = (string) $it['name'];
        // Theme zuerst: nie Installieren/Aktualisieren über den Plugin-Weg, nur Ansehen oder Themes verwalten
        if (($it['kind'] ?? 'plugin') === 'theme') {
            return $it['installed']
                ? '<a class="mgd-kit-catalog__button mgd-kit-catalog__button--quiet" href="themes.php">Themes verwalten</a>'
                : '<a class="mgd-kit-catalog__button" href="' . Text::e((string) $it['url']) . '" target="_blank" rel="noopener noreferrer">Ansehen <span class="screen-reader-text">(neuer Tab)</span></a>';
        }
        if ($it['state'] === 'update' && $nonce !== null) {
            // inaktiv lädt keinen Updater (Befund A19e), InactiveUpdates springt ein
            // ohne Update-Kennung kann auch InactiveUpdates nix anmelden > Hinweis statt Knopf ohne Wirkung
            if (($it['active'] ?? true) === false && ($it['refresh'] ?? false) === true && ($it['updateProduct'] ?? null) === null && ($it['file'] ?? '') !== '') {
                return '<span class="mgd-kit-catalog__unavailable">' . Text::e(self::INACTIVE_UPDATE) . '</span>'
                    . PluginToggle::form((string) $it['file'], $name, false, Tools::PAGE_CATALOG, $nonce)
                    . '<a class="mgd-kit-catalog__button mgd-kit-catalog__button--quiet" href="plugins.php">Verwalten</a>';
            }
            $file = (string) $it['updateFile'];
            // immer über UpdateNow: Angebot frisch + Aktiv-Zustand merken und nach dem Update wiederherstellen (A19c)
            $href = UpdateNow::url($file, $nonce);

            return '<a class="mgd-kit-catalog__button" href="' . Text::e($href) . '">Aktualisieren</a>';
        }
        if ($it['installed']) {
            // an/aus direkt hier, Verwalten bleibt als Link
            $toggle = ($it['file'] ?? '') !== '' ? PluginToggle::form((string) $it['file'], $name, (bool) $it['active'], Tools::PAGE_CATALOG, $nonce) : '';

            return $toggle . '<a class="mgd-kit-catalog__button mgd-kit-catalog__button--quiet" href="plugins.php">Verwalten</a>';
        }
        $canInstall = ($ctx['canInstall'] ?? false) === true && $product !== '' && $nonce !== null;
        if ($it['tier'] === 'free' && $it['updateProduct'] !== null && $canInstall) {
            $slug = (string) $it['slug'];

            return '<form method="post" action="admin-post.php"><input type="hidden" name="action" value="' . Text::e(CatalogInstaller::action($product)) . '">'
                . '<input type="hidden" name="slug" value="' . Text::e($slug) . '"><input type="hidden" name="_wpnonce" value="' . Text::e((string) $nonce(CatalogInstaller::nonceAction($product, $slug))) . '">'
                . '<button class="mgd-kit-catalog__button" type="submit" aria-label="' . Text::e($name . ' installieren') . '">Installieren <span aria-hidden="true">+</span></button></form>';
        }
        if ($it['tier'] === 'paid' || ($it['updateProduct'] !== null && !$canInstall)) {
            return '<a class="mgd-kit-catalog__button" href="' . Text::e((string) $it['url']) . '" target="_blank" rel="noopener noreferrer">Ansehen <span class="screen-reader-text">(neuer Tab)</span></a>';
        }

        return '<span class="mgd-kit-catalog__unavailable">Später erneut prüfen</span>';
    }
}
