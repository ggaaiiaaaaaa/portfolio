<?php
class QueryOptimizer {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Executes EXPLAIN to show index and execution plan
     */
    public function explainQuery($sql, $params = []) {
        $explainSql = "EXPLAIN " . $sql;
        $stmt = $this->conn->prepare($explainSql);
        $stmt->execute($params);
        $explainRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Run query to measure actual execution time
        $start = microtime(true);
        $execStmt = $this->conn->prepare($sql);
        $execStmt->execute($params);
        $results = $execStmt->fetchAll(PDO::FETCH_ASSOC);
        $timeMs = round((microtime(true) - $start) * 1000, 4);

        return [
            "sql" => $sql,
            "execution_time_ms" => $timeMs,
            "returned_rows" => count($results),
            "explain_plan" => $explainRows
        ];
    }

    /**
     * Runs side-by-side benchmark comparing Unoptimized vs Optimized SQL
     */
    public function runBenchmark($scenario = 'projects') {
        if ($scenario === 'internship') {
            $unoptSql = "
                SELECT 
                    r.id, 
                    r.week_number, 
                    r.hours,
                    (SELECT SUM(sub.hours) FROM internship_reports sub WHERE sub.week_number <= r.week_number) AS cumulative_hours
                FROM internship_reports r
                ORDER BY r.week_number ASC
            ";

            $optSql = "
                SELECT 
                    r.id, 
                    r.week_number, 
                    r.hours,
                    SUM(r.hours) OVER (ORDER BY r.week_number ASC) AS cumulative_hours
                FROM internship_reports r
                ORDER BY r.week_number ASC
            ";
            $title = "Cumulative Calculation: Correlated Subquery vs SQL Window Function";
        } else {
            $unoptSql = "
                SELECT 
                    p.id, 
                    p.title, 
                    p.project_type,
                    (SELECT GROUP_CONCAT(pt.tag_name) FROM project_tags pt WHERE pt.project_id = p.id) AS tags
                FROM projects p
                WHERE p.project_type = 'Full Stack'
            ";

            $optSql = "
                SELECT 
                    p.id, 
                    p.title, 
                    p.project_type,
                    GROUP_CONCAT(pt.tag_name SEPARATOR ', ') AS tags
                FROM projects p
                LEFT JOIN project_tags pt ON p.id = pt.project_id
                WHERE p.project_type = 'Full Stack'
                GROUP BY p.id
            ";
            $title = "Relational Aggregation: Correlated Subquery vs Indexed Clustered JOIN";
        }

        // Measure unoptimized
        $unoptTimes = [];
        for ($i = 0; $i < 5; $i++) {
            $t0 = microtime(true);
            $this->conn->query($unoptSql)->fetchAll();
            $unoptTimes[] = (microtime(true) - $t0) * 1000;
        }
        $avgUnopt = array_sum($unoptTimes) / count($unoptTimes);

        // Measure optimized
        $optTimes = [];
        for ($i = 0; $i < 5; $i++) {
            $t0 = microtime(true);
            $this->conn->query($optSql)->fetchAll();
            $optTimes[] = (microtime(true) - $t0) * 1000;
        }
        $avgOpt = array_sum($optTimes) / count($optTimes);

        $unoptExplain = $this->conn->query("EXPLAIN " . $unoptSql)->fetchAll(PDO::FETCH_ASSOC);
        $optExplain = $this->conn->query("EXPLAIN " . $optSql)->fetchAll(PDO::FETCH_ASSOC);

        $improvement = $avgUnopt > 0 ? round((($avgUnopt - $avgOpt) / $avgUnopt) * 100, 2) : 0;

        return [
            "title" => $title,
            "scenario" => $scenario,
            "unoptimized" => [
                "sql" => trim($unoptSql),
                "avg_time_ms" => round($avgUnopt, 4),
                "explain" => $unoptExplain
            ],
            "optimized" => [
                "sql" => trim($optSql),
                "avg_time_ms" => round($avgOpt, 4),
                "explain" => $optExplain
            ],
            "improvement_percent" => max(0, $improvement)
        ];
    }

    public function getDatabaseStats() {
        $tables = [
            'projects' => 'Total Projects',
            'internship_reports' => 'Internship Weeks',
            'skills' => 'Technical Skills',
            'certifications' => 'Certifications',
            'messages' => 'Inquiries'
        ];

        $counts = [];
        foreach ($tables as $t => $label) {
            $stmt = $this->conn->query("SELECT COUNT(*) AS total FROM `{$t}`");
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $counts[$t] = [
                "label" => $label,
                "count" => (int)($row['total'] ?? 0)
            ];
        }

        $hStmt = $this->conn->query("SELECT SUM(hours) AS total_hours FROM internship_reports");
        $hRow = $hStmt->fetch(PDO::FETCH_ASSOC);
        $counts['total_hours'] = (float)($hRow['total_hours'] ?? 0);

        return $counts;
    }

    public function getTableIndexes() {
        $tables = ['profile', 'skills', 'projects', 'project_tags', 'internship_reports', 'internship_skills', 'messages'];
        $indexes = [];

        foreach ($tables as $t) {
            $stmt = $this->conn->query("SHOW INDEX FROM `{$t}`");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $indexes[] = [
                    "table" => $t,
                    "key_name" => $r['Key_name'],
                    "column_name" => $r['Column_name'],
                    "type" => (int)$r['Non_unique'] === 0 ? "UNIQUE" : "INDEX",
                    "cardinality" => $r['Cardinality'] ?? "N/A"
                ];
            }
        }

        return $indexes;
    }
}
?>
