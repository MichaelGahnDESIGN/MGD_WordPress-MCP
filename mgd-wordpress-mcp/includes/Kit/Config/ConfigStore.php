<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Config;

// Speicher je Plattform (WP-Option, Shopware-SystemConfig, JTL-Einstellung). Kern kennt nur diese Schnittstelle
interface ConfigStore
{
    /** @return array<string,mixed> gespeicherte Werte (nur was gesetzt ist) */
    public function values(): array;

    /** @param array<string,mixed> $values komplette neue Werte, ersetzt die alten */
    public function save(array $values): bool;

    /** @return list<array<string,mixed>> Snapshots, neueste zuletzt */
    public function snapshots(): array;

    /** @param list<array<string,mixed>> $snapshots */
    public function saveSnapshots(array $snapshots): bool;
}
