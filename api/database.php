<?php
class Database {
    private $host = "localhost";
    private $db_name = "portfolio_db";
    private $username = "root";
    private $password = "";
    public $conn;

    public function getConnection() {
        if (getenv('VERCEL')) {
            return null;
        }

        $this->conn = null;
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4", 
                $this->username, 
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch (PDOException $exception) {
            http_response_code(500);
            echo json_encode([
                "status" => "error", 
                "message" => "Database connection error.", 
                "error" => $exception->getMessage()
            ]);
            exit();
        }
        return $this->conn;
    }

    public static function loadSnapshot() {
        $path = __DIR__ . '/../database/data.json';
        if (!file_exists($path)) {
            return ['profile' => [], 'projects' => [], 'skills_grouped' => []];
        }
        $decoded = json_decode(file_get_contents($path), true);
        return is_array($decoded) ? $decoded : ['profile' => [], 'projects' => [], 'skills_grouped' => []];
    }
}
?>
