<?php
class Skill {
    private $conn;
    private $table = "skills";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getAllSkills() {
        $query = "SELECT * FROM " . $this->table . " ORDER BY display_order ASC, id ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSkillsGrouped() {
        $skills = $this->getAllSkills();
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

    public function getSkillById($id) {
        $query = "SELECT * FROM " . $this->table . " WHERE id = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function addSkill($name, $category, $proficiency, $displayOrder = 0) {
        $query = "INSERT INTO " . $this->table . " (name, category, proficiency, display_order) VALUES (?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([$name, $category, $proficiency, $displayOrder]);
    }

    public function updateSkill($id, $name, $category, $proficiency, $displayOrder = 0) {
        $query = "UPDATE " . $this->table . " SET name = ?, category = ?, proficiency = ?, display_order = ? WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([$name, $category, $proficiency, $displayOrder, $id]);
    }

    public function deleteSkill($id) {
        $query = "DELETE FROM " . $this->table . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([$id]);
    }
}
?>
