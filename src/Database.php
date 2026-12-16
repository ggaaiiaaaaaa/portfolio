<?php
/**
 * Database Connection & SQL Query Performance Profiler
 * Implements PDO Singleton pattern with query timer, execution metrics & EXPLAIN plan analysis
 */

declare(strict_types=1);

namespace Portfolio;

use PDO;
use PDOException;
use PDOStatement;

class Database {
    private static ?Database $instance = null;
    private ?PDO $pdo = null;
    private array $queryLog = [];
    private float $totalExecutionTime = 0.0;

    private function __construct() {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false, // Native prepared statements for query plan reuse & security
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
        ];

        try {
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log("Database Connection Error: " . $e->getMessage());
            throw new PDOException("Database connection failure: " . $e->getMessage());
        }
    }

    public static function getInstance(): Database {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getConnection(): PDO {
        return $this->pdo;
    }

    /**
     * Executes a prepared query with performance instrumentation
     */
    public function executeQuery(string $sql, array $params = []): PDOStatement {
        $startTime = microtime(true);
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $durationMs = (microtime(true) - $startTime) * 1000;
        $this->totalExecutionTime += $durationMs;

        $this->queryLog[] = [
            'sql' => $sql,
            'params' => $params,
            'duration_ms' => round($durationMs, 4),
            'row_count' => $stmt->rowCount(),
            'timestamp' => microtime(true)
        ];

        return $stmt;
    }

    /**
     * Runs SQL EXPLAIN on a query to analyze index utilization and execution plan
     */
    public function explainQuery(string $sql, array $params = []): array {
        $explainSql = "EXPLAIN " . $sql;
        $stmt = $this->pdo->prepare($explainSql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function fetchAll(string $sql, array $params = []): array {
        return $this->executeQuery($sql, $params)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function fetchOne(string $sql, array $params = []): ?array {
        $result = $this->executeQuery($sql, $params)->fetch(PDO::FETCH_ASSOC);
        return $result !== false ? $result : null;
    }

    public function lastInsertId(): int {
        return (int)$this->pdo->lastInsertId();
    }

    public function getQueryLog(): array {
        return $this->queryLog;
    }

    public function getTotalExecutionTime(): float {
        return round($this->totalExecutionTime, 4);
    }
}
