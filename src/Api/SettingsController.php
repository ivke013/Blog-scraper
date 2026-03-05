<?php

namespace BlogScraper\Api;

use BlogScraper\Db\LocalDb;
use PDO;

class SettingsController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = LocalDb::getConnection();
    }

    public function get(string $key): ?string
    {
        $stmt = $this->db->prepare("SELECT value FROM settings WHERE `key` = ?");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return $row ? $row['value'] : null;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query("SELECT `key`, `value` FROM settings");
        $rows = $stmt->fetchAll();
        $result = [];
        foreach ($rows as $row) {
            $result[$row['key']] = $row['value'];
        }
        return $result;
    }

    public function set(string $key, string $value): bool
    {
        $stmt = $this->db->prepare("
            INSERT INTO settings (`key`, `value`) 
            VALUES (?, ?) 
            ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)
        ");
        return $stmt->execute([$key, $value]);
    }

    public function update(array $data): bool
    {
        $this->db->beginTransaction();
        try {
            foreach ($data as $key => $value) {
                $this->set($key, (string) $value);
            }
            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
