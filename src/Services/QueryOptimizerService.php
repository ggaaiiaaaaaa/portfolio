<?php
/**
 * Query Optimizer & Performance Analyzer Service
 * Provides EXPLAIN query plan parsing, benchmark simulations, and indexing metrics
 */

declare(strict_types=1);

namespace Portfolio\Services;

use Portfolio\Database;
use PDO;

class QueryOptimizerService {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Executes EXPLAIN and provides human-readable performance analysis
     */
    public function analyze(string $sql, array $params = []): array {
        $startTime = microtime(true);
        $explainRows = $this->db->explainQuery($sql, $params);
        $explainDuration = (microtime(true) - $startTime) * 1000;

        // Run the actual query to measure real execution time
        $execStart = microtime(true);
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        $dataRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $execDuration = (microtime(true) - $execStart) * 1000;

        $analysis = [];
        $totalRowsExamined = 0;
        $hasFullTableScan = false;
        $usesIndex = false;

        foreach ($explainRows as $row) {
            $type = strtoupper($row['type'] ?? 'UNKNOWN');
            $rows = (int)($row['rows'] ?? 0);
            $totalRowsExamined += $rows;

            if ($type === 'ALL') {
                $hasFullTableScan = true;
            }
            if (!empty($row['key'])) {
                $usesIndex = true;
            }

            $recommendation = match ($type) {
                'ALL' => 'Warning: Full table scan detected! Consider adding an index on the WHERE or JOIN conditions.',
                'INDEX' => 'Notice: Full index scan. Good if querying a small covering index, but consider narrower indexing.',
                'RANGE' => 'Optimal: Index range scan utilized (e.g. BETWEEN, >, <, IN).',
                'REF', 'EQ_REF' => 'Excellent: Index lookup utilized. Highly efficient O(log N) search.',
                'CONST', 'SYSTEM' => 'Maximum Performance: Constant table lookup via PRIMARY or UNIQUE key.',
                default => 'Standard execution plan.'
            };

            $analysis[] = [
                'table'          => $row['table'] ?? '',
                'type'           => $type,
                'possible_keys'  => $row['possible_keys'] ?? 'None',
                'key_used'       => $row['key'] ?? 'None (Scan)',
                'key_len'        => $row['key_len'] ?? '-',
                'rows_examined'  => $rows,
                'extra'          => $row['Extra'] ?? '',
                'recommendation' => $recommendation
            ];
        }

        return [
            'sql'                  => $sql,
            'execution_time_ms'    => round($execDuration, 4),
            'explain_time_ms'      => round($explainDuration, 4),
            'returned_rows'        => count($dataRows),
            'total_rows_examined'  => $totalRowsExamined,
            'has_full_table_scan'  => $hasFullTableScan,
            'uses_index'           => $usesIndex,
            'explain_details'      => $analysis
        ];
    }

    /**
     * Demonstrates Unoptimized Query vs Optimized Query benchmark comparison
     */
    public function runBenchmarkComparison(string $scenario = 'projects'): array {
        if ($scenario === 'internship') {
            // Scenario 1: Internship reports cumulative hours
            // Unoptimized: Correlated subquery executing per-row O(N^2)
            $unoptimizedSql = "
                SELECT 
                    r.id, 
                    r.week_number, 
                    r.hours,
                    (SELECT SUM(sub.hours) FROM internship_reports sub WHERE sub.week_number <= r.week_number) AS cumulative_hours
                FROM internship_reports r
                ORDER BY r.week_number ASC
            ";

            // Optimized: Window Function executing single pass O(N) with clustered index
            $optimizedSql = "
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
            // Scenario 2: Project with Tags
            // Unoptimized: Subquery string concatenation
            $unoptimizedSql = "
                SELECT 
                    p.id, 
                    p.title, 
                    p.project_type,
                    (SELECT GROUP_CONCAT(pt.tag_name) FROM project_tags pt WHERE pt.project_id = p.id) AS tags
                FROM projects p
                WHERE p.project_type = 'Full Stack'
            ";

            // Optimized: Covering JOIN with composite index idx_proj_tag
            $optimizedSql = "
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

        // Run unoptimized 5 times to average
        $unoptTimes = [];
        for ($i = 0; $i < 5; $i++) {
            $t0 = microtime(true);
            $this->db->getConnection()->query($unoptimizedSql)->fetchAll();
            $unoptTimes[] = (microtime(true) - $t0) * 1000;
        }
        $avgUnopt = array_sum($unoptTimes) / count($unoptTimes);

        // Run optimized 5 times to average
        $optTimes = [];
        for ($i = 0; $i < 5; $i++) {
            $t0 = microtime(true);
            $this->db->getConnection()->query($optimizedSql)->fetchAll();
            $optTimes[] = (microtime(true) - $t0) * 1000;
        }
        $avgOpt = array_sum($optTimes) / count($optTimes);

        $unoptExplain = $this->db->explainQuery($unoptimizedSql);
        $optExplain = $this->db->explainQuery($optimizedSql);

        $improvementPercent = $avgUnopt > 0 ? round((($avgUnopt - $avgOpt) / $avgUnopt) * 100, 2) : 0;

        return [
            'scenario' => $scenario,
            'title' => $title,
            'unoptimized' => [
                'sql' => trim($unoptimizedSql),
                'avg_time_ms' => round($avgUnopt, 4),
                'explain' => $unoptExplain
            ],
            'optimized' => [
                'sql' => trim($optimizedSql),
                'avg_time_ms' => round($avgOpt, 4),
                'explain' => $optExplain
            ],
            'improvement_percent' => max(0, $improvementPercent)
        ];
    }

    /**
     * Inspects active database indexes on all tables
     */
    public function getIndexesOverview(): array {
        $tables = ['profile', 'skills', 'projects', 'project_tags', 'internship_reports', 'internship_skills', 'messages'];
        $indexes = [];

        foreach ($tables as $table) {
            $rows = $this->db->fetchAll("SHOW INDEX FROM `{$table}`");
            foreach ($rows as $r) {
                $indexes[] = [
                    'table'        => $table,
                    'key_name'     => $r['Key_name'],
                    'column_name'  => $r['Column_name'],
                    'non_unique'   => (int)$r['Non_unique'] === 0 ? 'UNIQUE' : 'INDEX',
                    'index_type'   => $r['Index_type'],
                    'cardinality'  => $r['Cardinality'] ?? 'N/A'
                ];
            }
        }

        return $indexes;
    }

    /**
     * Database status and row counts
     */
    public function getDatabaseStats(): array {
        $tables = [
            'projects' => 'Total Projects',
            'internship_reports' => 'Internship Weeks',
            'skills' => 'Technical Skills',
            'certifications' => 'Certifications',
            'messages' => 'Contact Inquiries'
        ];

        $stats = [];
        foreach ($tables as $tbl => $label) {
            $row = $this->db->fetchOne("SELECT COUNT(*) AS total FROM `{$tbl}`");
            $stats[$tbl] = [
                'label' => $label,
                'count' => (int)($row['total'] ?? 0)
            ];
        }

        $rowHours = $this->db->fetchOne("SELECT SUM(hours) AS total_hours FROM internship_reports");
        $stats['total_hours'] = (float)($rowHours['total_hours'] ?? 0);

        return $stats;
    }
}
