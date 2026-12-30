<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Platform\WordPress;

// WordPress hängt an seinen Standard-User-Agent die Website-Adresse an > für MGD-Anfragen neutrale Kennung ohne Adresse
final class UserAgent
{
    public const NEUTRAL = 'MGDKit/1.0 (wordpress)';
    public const HOST = 'theme.michael-gahn.de';

    private static bool $on = false;

    /** gilt für alle WP-Anfragen an unseren Dienst, auch aus älterem Code im selben Plugin */
    public static function register(): void
    {
        if (!self::$on && function_exists('add_filter')) {
            self::$on = true;
            \add_filter('http_request_args', [self::class, 'filter'], 999, 2);
        }
    }

    public static function filter(mixed $args, mixed $url = ''): mixed
    {
        if (is_array($args) && is_string($url) && strtolower((string) parse_url($url, PHP_URL_HOST)) === self::HOST) {
            $args['user-agent'] = self::NEUTRAL;
        }

        return $args;
    }
}
