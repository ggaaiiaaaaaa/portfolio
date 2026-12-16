<?php
/**
 * Internship Repository - Demonstrates SQL Window Functions & Relational Mapping
 */

declare(strict_types=1);

namespace Portfolio\Repositories;

use Portfolio\Database;
use PDO;

class InternshipRepository {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Optimized SQL query demonstrating Window Functions for cumulative sum computation
     * and efficient relational hydration in 2 queries instead of 1 + N queries
     */
    public function getAllWithSkills(): array {
        // Query 1: Fetch all reports with SQL Window Function for running cumulative hours calculation
        $sql = "
            SELECT 
                id, 
                week_number, 
                title, 
                date_range, 
                hours, 
                cumulative_hours,
                SUM(hours) OVER (ORDER BY week_number ASC) AS calculated_cumulative,
                milestone, 
                activities, 
                accomplishments, 
                challenges,
                created_at
            FROM internship_reports
            ORDER BY week_number ASC
        ";

        $reports = $this->db->fetchAll($sql);
        if (empty($reports)) {
            return [];
        }

        // Query 2: Batch fetch all skills in a single indexed query
        $skillsSql = "
            SELECT report_id, skill_name, application_example 
            FROM internship_skills 
            ORDER BY id ASC
        ";
        $allSkills = $this->db->fetchAll($skillsSql);

        $skillsByReport = [];
        foreach ($allSkills as $s) {
            $skillsByReport[$s['report_id']][] = [
                'name' => $s['skill_name'],
                'example' => $s['application_example']
            ];
        }

        foreach ($reports as &$rep) {
            $rep['skills'] = $skillsByReport[$rep['id']] ?? [];
            $rep['milestone'] = (bool)$rep['milestone'];
            $rep['hours'] = (float)$rep['hours'];
            $rep['cumulative_hours'] = (float)$rep['cumulative_hours'];
            $rep['calculated_cumulative'] = (float)($rep['calculated_cumulative'] ?? $rep['cumulative_hours']);
        }

        return $reports;
    }

    public function getByWeek(int $week): ?array {
        $sql = "SELECT * FROM internship_reports WHERE week_number = ? LIMIT 1";
        $report = $this->db->fetchOne($sql, [$week]);
        if (!$report) {
            return null;
        }

        $skills = $this->db->fetchAll(
            "SELECT skill_name, application_example FROM internship_skills WHERE report_id = ? ORDER BY id ASC",
            [$report['id']]
        );

        $report['skills'] = array_map(fn($s) => [$s['skill_name'], $s['application_example']], $skills);
        $report['milestone'] = (bool)$report['milestone'];
        return $report;
    }

    public function createReport(array $data, array $skills = []): int {
        // Calculate cumulative hours dynamically
        $prevHours = $this->db->fetchOne("SELECT SUM(hours) AS total FROM internship_reports");
        $cumulative = ((float)($prevHours['total'] ?? 0)) + (float)$data['hours'];

        $sql = "INSERT INTO internship_reports (
            week_number, title, date_range, hours, cumulative_hours, milestone, activities, accomplishments, challenges
        ) VALUES (:week, :title, :date_range, :hours, :cumulative, :milestone, :activities, :accomplishments, :challenges)";

        $this->db->executeQuery($sql, [
            ':week'            => (int)$data['week_number'],
            ':title'           => $data['title'],
            ':date_range'      => $data['date_range'],
            ':hours'           => (float)$data['hours'],
            ':cumulative'      => $cumulative,
            ':milestone'       => !empty($data['milestone']) ? 1 : 0,
            ':activities'      => $data['activities'],
            ':accomplishments' => $data['accomplishments'],
            ':challenges'      => $data['challenges']
        ]);

        $reportId = $this->db->lastInsertId();
        $this->syncSkills($reportId, $skills);

        return $reportId;
    }

    public function updateReport(int $id, array $data, array $skills = []): bool {
        $sql = "UPDATE internship_reports SET 
            week_number = :week,
            title = :title,
            date_range = :date_range,
            hours = :hours,
            milestone = :milestone,
            activities = :activities,
            accomplishments = :accomplishments,
            challenges = :challenges
            WHERE id = :id";

        $this->db->executeQuery($sql, [
            ':week'            => (int)$data['week_number'],
            ':title'           => $data['title'],
            ':date_range'      => $data['date_range'],
            ':hours'           => (float)$data['hours'],
            ':milestone'       => !empty($data['milestone']) ? 1 : 0,
            ':activities'      => $data['activities'],
            ':accomplishments' => $data['accomplishments'],
            ':challenges'      => $data['challenges'],
            ':id'              => $id
        ]);

        $this->syncSkills($id, $skills);
        $this->recalculateAllCumulativeHours();

        return true;
    }

    public function deleteReport(int $id): bool {
        $stmt = $this->db->executeQuery("DELETE FROM internship_reports WHERE id = ?", [$id]);
        $this->recalculateAllCumulativeHours();
        return $stmt->rowCount() > 0;
    }

    public function getTotalHours(): float {
        $row = $this->db->fetchOne("SELECT SUM(hours) AS total FROM internship_reports");
        return (float)($row['total'] ?? 0);
    }

    private function recalculateAllCumulativeHours(): void {
        $reports = $this->db->fetchAll("SELECT id, hours FROM internship_reports ORDER BY week_number ASC");
        $cumulative = 0.0;
        $stmt = $this->db->getConnection()->prepare("UPDATE internship_reports SET cumulative_hours = ? WHERE id = ?");
        foreach ($reports as $r) {
            $cumulative += (float)$r['hours'];
            $stmt->execute([$cumulative, $r['id']]);
        }
    }

    private function syncSkills(int $reportId, array $skills): void {
        $this->db->executeQuery("DELETE FROM internship_skills WHERE report_id = ?", [$reportId]);
        if (!empty($skills)) {
            $stmt = $this->db->getConnection()->prepare("INSERT INTO internship_skills (report_id, skill_name, application_example) VALUES (?, ?, ?)");
            foreach ($skills as $s) {
                if (is_array($s) && !empty($s[0])) {
                    $stmt->execute([$reportId, $s[0], $s[1] ?? '']);
                } elseif (is_array($s) && isset($s['name'])) {
                    $stmt->execute([$reportId, $s['name'], $s['example'] ?? '']);
                }
            }
        }
    }
}
