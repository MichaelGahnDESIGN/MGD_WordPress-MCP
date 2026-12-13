<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Platform\WordPress;

use Mgd\WordPressMcp\Kit\Config\ConfigStore;

// Speicher für WordPress: Werte = Einstellungs-Array des Plugins (eine Option), Snapshots eigene Option ohne Autoload
final class ConfigStoreWp implements ConfigStore
{
    public function __construct(private readonly string $optionName, private readonly string $snapOption)
    {
    }

    public function values(): array
    {
        $v = \get_option($this->optionName, []);

        return is_array($v) ? $v : [];
    }

    public function save(array $values): bool
    {
        if ($values === $this->values()) {
            return true;
        }

        return \update_option($this->optionName, $values) === true;
    }

    public function snapshots(): array
    {
        $v = \get_option($this->snapOption, []);

        return is_array($v) ? array_values($v) : [];
    }

    public function saveSnapshots(array $snapshots): bool
    {
        if ($snapshots === $this->snapshots()) {
            return true;
        }

        return \update_option($this->snapOption, $snapshots, false) === true;
    }
}
