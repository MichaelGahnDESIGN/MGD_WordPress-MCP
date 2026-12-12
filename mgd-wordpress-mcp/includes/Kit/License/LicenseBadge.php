<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\License;

// Art (Free/Pro) + Status + Farbe, ohne Shopsystem. WP LicenseBadge nutzt das auch
final class LicenseBadge
{
    // klares "vorbei" vs. "stimmt nicht"
    private const EXPIRED = ['token_expired', 'token_revoked'];

    /**
     * @param bool $hasPro Plugin hat überhaupt Pro-Funktionen
     * @param bool $active Lizenz gültig UND schaltet dieses Plugin frei
     * @param array{valid:bool,tier:string,reason:string,source:string,entitlements:list<string>} $state LicenseClient::state()
     * @return array{art:string,status:string,tone:string}
     */
    public static function build(bool $hasPro, bool $active, array $state, int $end = 0): array
    {
        if (!$hasPro) {
            return ['art' => LicenseCardTexts::FREE, 'status' => LicenseCardTexts::NO_PRO, 'tone' => 'grey'];
        }
        if ($active) {
            $status = match (true) {
                $state['source'] === 'grace' => LicenseCardTexts::GRACE,
                $end > 0 => sprintf(LicenseCardTexts::VALID_UNTIL, self::date($end)),
                default => LicenseCardTexts::VALID,
            };

            return ['art' => LicenseCardTexts::PRO, 'status' => $status, 'tone' => $state['source'] === 'grace' ? 'orange' : 'green'];
        }
        [$status, $tone] = match (true) {
            $state['valid'] => [LicenseCardTexts::NOT_INCLUDED, 'grey'],
            in_array($state['reason'], ['no_token', 'disabled'], true) => [LicenseCardTexts::NONE, 'grey'],
            in_array($state['reason'], self::EXPIRED, true) => [LicenseCardTexts::EXPIRED, 'red'],
            // Server weg ohne Gnadenfrist: nix behaupten
            $state['reason'] === 'unreachable' => [LicenseCardTexts::UNKNOWN, 'grey'],
            default => [LicenseCardTexts::INVALID, 'red'],
        };

        return ['art' => LicenseCardTexts::FREE, 'status' => $status, 'tone' => $tone];
    }

    /** Plugin mit eigener Lizenzseite > nur sagen wo, nix behaupten */
    public static function own(): array
    {
        return ['art' => LicenseCardTexts::OWN_ART, 'status' => LicenseCardTexts::OWN_WHERE, 'tone' => 'grey'];
    }

    public static function date(int $ts, bool $time = false): string
    {
        $f = $time ? 'd.m.Y H:i' : 'd.m.Y';

        return function_exists('wp_date') ? (string) \wp_date($f, $ts) : gmdate($f, $ts);
    }
}
