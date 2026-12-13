<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Config;

// Kanonisches JSON (Schlüssel sortiert, kein Leerraum), damit Prüfsumme und Hash überall gleich sind
// Angelehnt an RFC 8785, reicht hier weil nur Text, Ja/Nein und ganze Zahlen vorkommen
final class Canon
{
    public static function json(mixed $v): string
    {
        return (string) json_encode(self::sort($v), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    }

    private static function sort(mixed $v): mixed
    {
        if (!is_array($v)) {
            return $v;
        }
        if (array_is_list($v)) {
            return array_map([self::class, 'sort'], $v);
        }
        ksort($v, SORT_STRING);

        return array_map([self::class, 'sort'], $v);
    }
}
