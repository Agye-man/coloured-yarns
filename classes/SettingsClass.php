<?php
require_once __DIR__ . '/../core/db_class.php';

/**
 * Model: site settings (site_settings table), stored as key => value text.
 */
class SettingsClass extends Database
{
    /** @return array<string,string> */
    public function getAll(): array
    {
        $rows = $this->fetchAll('SELECT setting_key, setting_value FROM cy_site_settings');
        return array_column($rows, 'setting_value', 'setting_key');
    }

    /** @param array<string,string> $values */
    public function save(array $values): void
    {
        foreach ($values as $key => $value) {
            $this->execute(
                'INSERT INTO cy_site_settings (setting_key, setting_value) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
                'ss', [$key, (string) $value]
            );
        }
    }
}
