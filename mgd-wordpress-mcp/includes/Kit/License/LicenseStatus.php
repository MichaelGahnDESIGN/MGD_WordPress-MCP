<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\License;

// Daten für die Status-Karte von JTL + Shopware (WP hat seine eigene mit Liste je Plugin). Nie der Schlüssel selbst
final class LicenseStatus
{
    /** @return array{art:string,package:string,status:string,tone:string,until:string,domain:string,checked:string,hasToken:bool} */
    public static function of(LicenseClient $l): array
    {
        $state = $l->state();
        $end = $l->periodEnd();
        $b = LicenseBadge::build(true, $state['valid'] && $state['entitlements'] !== [], $state, $end);
        $sku = $l->packageSku();
        $pkg = $sku === '' ? '–' : (LicenseCardTexts::PACKAGES[$sku] ?? $sku);
        $at = $l->checkedAt();
        $has = $l->hasToken();

        return [
            'art' => $b['art'],
            'package' => $pkg,
            'status' => $has ? $b['status'] : LicenseCardTexts::NONE,
            'tone' => $has ? $b['tone'] : 'grey',
            'until' => $end > 0 && $state['valid'] ? LicenseBadge::date($end) : '–',
            'domain' => $l->domain() !== '' ? $l->domain() : '–',
            'checked' => $at > 0 ? LicenseBadge::date($at, true) : '–',
            'hasToken' => $has,
        ];
    }
}
