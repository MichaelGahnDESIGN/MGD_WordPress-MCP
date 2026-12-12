<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Platform\WordPress;

use Mgd\WordPressMcp\Kit\License\LicenseClient;
use Mgd\WordPressMcp\Kit\Support\Text;

// Lizenz je Plugin: Art (Free/Pro) + Status, aus der zentralen Lizenz. Rein, ohne WP testbar
final class LicenseBadge
{
    /**
     * @param list<string> $pro Berechtigungen, die das Plugin freischalten (leer = keine Pro-Version)
     * @param array{valid:bool,tier:string,reason:string,source:string,entitlements:list<string>} $state LicenseClient::state()
     * @param bool $own Plugin hat eigene Lizenzseite (Themes)
     * @return array{art:string,status:string,tone:string}
     */
    public static function of(array $pro, array $state, int $end = 0, bool $own = false): array
    {
        if ($own && $pro === []) {
            return \Mgd\WordPressMcp\Kit\License\LicenseBadge::own();
        }
        // Logik liegt im neutralen Baustein (gleich für JTL + Shopware)
        return \Mgd\WordPressMcp\Kit\License\LicenseBadge::build($pro !== [], $state['valid'] && array_intersect($pro, $state['entitlements']) !== [], $state, $end);
    }

    /** @param list<string> $pro */
    public static function fromClient(array $pro, LicenseClient $l): array
    {
        return self::of($pro, $l->state(), $l->periodEnd());
    }

    /** @param array{art:string,status:string,tone:string} $b */
    public static function html(array $b): string
    {
        return '<span class="mgd-tools-lic"><strong>' . Text::e($b['art']) . '</strong> <span class="mgd-tools-badge mgd-tools-badge--' . Text::e($b['tone']) . '">'
            . Text::e($b['status']) . '</span></span>';
    }
}
