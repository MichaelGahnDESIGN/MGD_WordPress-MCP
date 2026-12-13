<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\License;

// Daten für die Status-Karte von JTL + Shopware (WP hat seine eigene mit Liste je Plugin). Nie der Schlüssel selbst
final class LicenseStatus
{
    /** @return array{art:string,package:string,status:string,tone:string,until:string,domain:string,checked:string,hasToken:bool,next:string,packageNote:string} */
    public static function of(LicenseClient $l): array
    {
        $state = $l->state();
        $end = $l->periodEnd();
        // Paket-Karte: ein gültiger Schlüssel ist "Gültig", egal wie die Liste der Funktionen aussieht (je Plugin gilt das nur auf WP)
        // Datum steht in eigener Zeile, Schild nur Gültig / Abgelaufen
        $b = LicenseBadge::build(true, $state['valid'], $state, 0);
        $sku = $l->packageSku();
        $pkg = LicenseCardTexts::packageName($sku);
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
            'next' => LicenseCardTexts::nextStep($state, $has),
            'packageNote' => $l->watermark() !== '' ? sprintf(LicenseCardTexts::WATERMARK, $l->watermark()) : '',
        ];
    }
}
