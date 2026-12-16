<?php
/**
 * Skill Repository - Categorized Technical Competencies
 */

declare(strict_types=1);

namespace Portfolio\Repositories;

use Portfolio\Database;
use PDO;

class SkillRepository {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function getAllGrouped(): array {
        $sql = "SELECT * FROM skills ORDER BY category ASC, display_order ASC, name ASC";
        $skills = $this->db->fetchAll($sql);

        $grouped = [
            'Frontend' => [],
            'Backend & Database' => [],
            'Mobile & Tools' => [],
            'Soft Skills' => []
        ];

        foreach ($skills as $s) {
            $cat = $s['category'] ?? 'Frontend';
            if (!isset($grouped[$cat])) {
                $grouped[$cat] = [];
            }
            $grouped[$cat][] = $s;
        }

        return $grouped;
    }

    public function getAll(): array {
        return $this->db->fetchAll("SELECT * FROM skills ORDER BY display_order ASC, id ASC");
    }

    public function create(string $name, string $category, int $proficiency, int $order = 0): int {
        $sql = "INSERT INTO skills (name, category, proficiency, display_order) VALUES (?, ?, ?, ?)";
        $this->db->executeQuery($sql, [$name, $category, $proficiency, $order]);
        return $this->db->lastInsertId();
    }

    public function update(int $id, string $name, string $category, int $proficiency, int $order = 0): bool {
        $sql = "UPDATE skills SET name = ?, category = ?, proficiency = ?, display_order = ? WHERE id = ?";
        $stmt = $this->db->executeQuery($sql, [$name, $category, $proficiency, $order, $id]);
        return $stmt->rowCount() >= 0;
    }

    public function delete(int $id): bool {
        $stmt = $this->db->executeQuery("DELETE FROM skills WHERE id = ?", [$id]);
        return $stmt->rowCount() > 0;
    }
}
