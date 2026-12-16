<?php
class Internship {
    private $conn;
    private $table = "internship_reports";

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Optimized SQL Window Function: Computes cumulative hours in a single pass O(N)
     * Batch loads all related skills in 1 indexed query to avoid N+1 queries.
     */
    public function getAllReports() {
        $query = "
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
            FROM " . $this->table . "
            ORDER BY week_number ASC
        ";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($reports)) {
            return [];
        }

        // Batch load skills
        $skillsQuery = "SELECT report_id, skill_name, application_example FROM internship_skills ORDER BY id ASC";
        $skillsStmt = $this->conn->prepare($skillsQuery);
        $skillsStmt->execute();
        $allSkills = $skillsStmt->fetchAll(PDO::FETCH_ASSOC);

        $skillsMap = [];
        foreach ($allSkills as $s) {
            $skillsMap[$s['report_id']][] = [
                'name' => $s['skill_name'],
                'example' => $s['application_example']
            ];
        }

        foreach ($reports as &$rep) {
            $rep['skills'] = $skillsMap[$rep['id']] ?? [];
            $rep['milestone'] = (bool)$rep['milestone'];
            $rep['hours'] = (float)$rep['hours'];
            $rep['cumulative_hours'] = (float)($rep['calculated_cumulative'] ?? $rep['cumulative_hours']);
        }

        return $reports;
    }

    public function getReportByWeek($week) {
        $query = "SELECT * FROM " . $this->table . " WHERE week_number = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$week]);
        $report = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$report) {
            return null;
        }

        $sQuery = "SELECT skill_name, application_example FROM internship_skills WHERE report_id = ? ORDER BY id ASC";
        $sStmt = $this->conn->prepare($sQuery);
        $sStmt->execute([$report['id']]);
        $skills = $sStmt->fetchAll(PDO::FETCH_ASSOC);

        $report['skills'] = array_map(fn($s) => [$s['skill_name'], $s['application_example']], $skills);
        $report['milestone'] = (bool)$report['milestone'];
        return $report;
    }

    public function getReportById($id) {
        $query = "SELECT * FROM " . $this->table . " WHERE id = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$id]);
        $report = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$report) {
            return null;
        }

        $sQuery = "SELECT skill_name, application_example FROM internship_skills WHERE report_id = ? ORDER BY id ASC";
        $sStmt = $this->conn->prepare($sQuery);
        $sStmt->execute([$id]);
        $skills = $sStmt->fetchAll(PDO::FETCH_ASSOC);

        $report['skills'] = $skills;
        $report['milestone'] = (bool)$report['milestone'];
        return $report;
    }

    public function addReport($weekNumber, $title, $dateRange, $hours, $milestone, $activities, $accomplishments, $challenges, $skills = []) {
        $query = "INSERT INTO " . $this->table . " (
            week_number, title, date_range, hours, cumulative_hours, milestone, activities, accomplishments, challenges
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $this->conn->prepare($query);
        $result = $stmt->execute([
            $weekNumber, 
            $title, 
            $dateRange, 
            $hours, 
            $hours, 
            $milestone ? 1 : 0, 
            $activities, 
            $accomplishments, 
            $challenges
        ]);

        if ($result) {
            $reportId = $this->conn->lastInsertId();
            $this->syncSkills($reportId, $skills);
            $this->recalculateCumulativeHours();
            return $reportId;
        }

        return false;
    }

    public function updateReport($id, $weekNumber, $title, $dateRange, $hours, $milestone, $activities, $accomplishments, $challenges, $skills = []) {
        $query = "UPDATE " . $this->table . " SET 
            week_number = ?, 
            title = ?, 
            date_range = ?, 
            hours = ?, 
            milestone = ?, 
            activities = ?, 
            accomplishments = ?, 
            challenges = ? 
            WHERE id = ?";

        $stmt = $this->conn->prepare($query);
        $result = $stmt->execute([
            $weekNumber, 
            $title, 
            $dateRange, 
            $hours, 
            $milestone ? 1 : 0, 
            $activities, 
            $accomplishments, 
            $challenges, 
            $id
        ]);

        if ($result) {
            $this->syncSkills($id, $skills);
            $this->recalculateCumulativeHours();
            return true;
        }

        return false;
    }

    public function deleteReport($id) {
        $query = "DELETE FROM " . $this->table . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $res = $stmt->execute([$id]);
        if ($res) {
            $this->recalculateCumulativeHours();
        }
        return $res;
    }

    public function getTotalHours() {
        $stmt = $this->conn->query("SELECT SUM(hours) AS total FROM " . $this->table);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (float)($row['total'] ?? 0);
    }

    private function recalculateCumulativeHours() {
        $stmt = $this->conn->query("SELECT id, hours FROM " . $this->table . " ORDER BY week_number ASC");
        $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $cumulative = 0.0;
        $updateStmt = $this->conn->prepare("UPDATE " . $this->table . " SET cumulative_hours = ? WHERE id = ?");
        foreach ($reports as $r) {
            $cumulative += (float)$r['hours'];
            $updateStmt->execute([$cumulative, $r['id']]);
        }
    }

    private function syncSkills($reportId, $skills) {
        $del = $this->conn->prepare("DELETE FROM internship_skills WHERE report_id = ?");
        $del->execute([$reportId]);

        if (!empty($skills) && is_array($skills)) {
            $ins = $this->conn->prepare("INSERT INTO internship_skills (report_id, skill_name, application_example) VALUES (?, ?, ?)");
            foreach ($skills as $s) {
                if (is_array($s) && isset($s['name'])) {
                    $ins->execute([$reportId, $s['name'], $s['example'] ?? '']);
                } elseif (is_array($s) && isset($s[0])) {
                    $ins->execute([$reportId, $s[0], $s[1] ?? '']);
                }
            }
        }
    }
}
?>
