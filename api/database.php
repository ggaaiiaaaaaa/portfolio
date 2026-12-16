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
        $binId = getenv('JSONBIN_BIN_ID');
        $masterKey = getenv('JSONBIN_MASTER_KEY');

        if ($binId && $masterKey && function_exists('curl_init')) {
            $ch = curl_init("https://api.jsonbin.io/v3/b/" . urlencode($binId) . "/latest?meta=false");
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_HTTPHEADER => [
                    "X-Master-Key: " . $masterKey
                ]
            ]);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode >= 200 && $httpCode < 300 && $response) {
                $decoded = json_decode($response, true);
                if (is_array($decoded) && (isset($decoded['projects']) || isset($decoded['profile']))) {
                    return $decoded;
                }
            }
        }

        $path = __DIR__ . '/../database/data.json';
        if (!file_exists($path)) {
            return ['profile' => [], 'projects' => [], 'skills_grouped' => [], 'messages' => []];
        }
        $decoded = json_decode(file_get_contents($path), true);
        return is_array($decoded) ? $decoded : ['profile' => [], 'projects' => [], 'skills_grouped' => [], 'messages' => []];
    }

    public static function saveSnapshot(array $data) {
        $binId = getenv('JSONBIN_BIN_ID');
        $masterKey = getenv('JSONBIN_MASTER_KEY');

        if (!$binId || !$masterKey || !function_exists('curl_init')) {
            return false;
        }

        $ch = curl_init("https://api.jsonbin.io/v3/b/" . urlencode($binId));
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => "PUT",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_POSTFIELDS => json_encode($data, JSON_UNESCAPED_SLASHES),
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json",
                "X-Master-Key: " . $masterKey
            ]
        ]);
        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return ($httpCode >= 200 && $httpCode < 300);
    }
}
?>
