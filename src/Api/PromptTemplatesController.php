<?php

namespace BlogScraper\Api;

use BlogScraper\Db\LocalDb;
use PDO;

class PromptTemplatesController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = LocalDb::getConnection();
    }

    public function list(?string $categoryFilter = null, ?string $searchFilter = null): array
    {
        $sql = "SELECT * FROM ai_prompt_templates WHERE 1=1";
        $params = [];

        if ($categoryFilter !== null && $categoryFilter !== '') {
            $sql .= " AND category = ?";
            $params[] = $categoryFilter;
        }

        if ($searchFilter !== null && $searchFilter !== '') {
            $sql .= " AND (name LIKE ? OR description LIKE ? OR prompt_text LIKE ?)";
            $searchTerm = '%' . $searchFilter . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        $sql .= " ORDER BY category, name";

        $stmt = $params ? $this->db->prepare($sql) : $this->db->query($sql);
        if ($params) {
            $stmt->execute($params);
        }
        return $stmt->fetchAll();
    }

    public function get(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM ai_prompt_templates WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO ai_prompt_templates (name, description, prompt_text, category, is_active)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $data['name'] ?? '',
            $data['description'] ?? null,
            $data['prompt_text'] ?? '',
            $data['category'] ?? null,
            isset($data['is_active']) ? (int) $data['is_active'] : 1
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare("
            UPDATE ai_prompt_templates SET
                name = ?,
                description = ?,
                prompt_text = ?,
                category = ?,
                is_active = ?
            WHERE id = ?
        ");
        return $stmt->execute([
            $data['name'] ?? '',
            $data['description'] ?? null,
            $data['prompt_text'] ?? '',
            $data['category'] ?? null,
            isset($data['is_active']) ? (int) $data['is_active'] : 1,
            $id
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM ai_prompt_templates WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
