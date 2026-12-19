<?php
class Database {
    private $host = "localhost";
    private $db_name = "portfolio_db";
    private $username = "root";
    private $password = "";
    public $conn;

    public function getConnection() {
        $envHost = getenv('DB_HOST');
        $envPort = getenv('DB_PORT') ?: '4000';
        $envName = getenv('DB_NAME');
        $envUser = getenv('DB_USER');
        $envPass = getenv('DB_PASS');

        if ($envHost && $envName && $envUser !== false) {
            $this->conn = null;
            try {
                $options = [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ];
                if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
                    $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
                }
                if (defined('PDO::MYSQL_ATTR_SSL_CA')) {
                    $caCandidates = [
                        __DIR__ . '/../config/isrgrootx1.pem',
                        '/etc/ssl/certs/ca-certificates.crt',
                        '/etc/pki/tls/certs/ca-bundle.crt'
                    ];
                    foreach ($caCandidates as $caPath) {
                        if (file_exists($caPath)) {
                            $options[PDO::MYSQL_ATTR_SSL_CA] = $caPath;
                            break;
                        }
                    }
                }
                $this->conn = new PDO(
                    "mysql:host=" . $envHost . ";port=" . $envPort . ";dbname=" . $envName . ";charset=utf8mb4",
                    $envUser,
                    (string)$envPass,
                    $options
                );
            } catch (PDOException $exception) {
                http_response_code(500);
                echo json_encode([
                    "status" => "error",
                    "message" => "TiDB / MySQL connection error.",
                    "error" => $exception->getMessage()
                ]);
                exit();
            }
            return $this->conn;
        }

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

    private static function getSupabaseUrl() {
        return getenv('SUPABASE_URL') ?: getenv('NEXT_PUBLIC_SUPABASE_URL') ?: '';
    }

    private static function getSupabaseKey() {
        return getenv('SUPABASE_KEY')
            ?: getenv('SUPABASE_SERVICE_ROLE_KEY')
            ?: getenv('SUPABASE_ANON_KEY')
            ?: getenv('NEXT_PUBLIC_SUPABASE_ANON_KEY')
            ?: '';
    }

    public static function hasSupabase() {
        return !empty(self::getSupabaseUrl()) && !empty(self::getSupabaseKey());
    }

    public static function supabaseRequest($method, $endpoint, $body = null, $prefer = null) {
        $baseUrl = rtrim((string)self::getSupabaseUrl(), '/');
        $apiKey = (string)self::getSupabaseKey();

        if (!$baseUrl || !$apiKey || !function_exists('curl_init')) {
            return ['ok' => false, 'code' => 500, 'data' => null, 'error' => 'Supabase not configured'];
        }

        $headers = [
            'apikey: ' . $apiKey,
            'Content-Type: application/json'
        ];
        if (strpos($apiKey, 'eyJ') === 0) {
            $headers[] = 'Authorization: Bearer ' . $apiKey;
        }
        if ($prefer) {
            $headers[] = 'Prefer: ' . $prefer;
        }

        $ch = curl_init($baseUrl . '/rest/v1/' . ltrim($endpoint, '/'));
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => $headers
        ]);

        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_SLASHES));
        }

        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        $decoded = $resp ? json_decode($resp, true) : null;
        return [
            'ok' => ($code >= 200 && $code < 300),
            'code' => $code,
            'data' => $decoded,
            'error' => $err ?: ($decoded['message'] ?? null)
        ];
    }

    public static function loadSnapshot() {
        if (self::hasSupabase()) {
            $profRes = self::supabaseRequest('GET', 'profile?select=*&order=id.asc&limit=1');
            $projRes = self::supabaseRequest('GET', 'projects?select=*&order=display_order.asc,id.asc');
            $skillRes = self::supabaseRequest('GET', 'skills?select=*&order=display_order.asc,id.asc');

            if ($profRes['ok'] && $projRes['ok'] && $skillRes['ok']) {
                $grouped = [];
                foreach ($skillRes['data'] ?? [] as $s) {
                    $cat = $s['category'] ?? 'Other';
                    if (!isset($grouped[$cat])) {
                        $grouped[$cat] = [];
                    }
                    $grouped[$cat][] = $s;
                }

                return [
                    'profile' => $profRes['data'][0] ?? [],
                    'projects' => $projRes['data'] ?? [],
                    'skills_grouped' => $grouped
                ];
            }
        }

        $path = __DIR__ . '/../database/data.json';
        if (!file_exists($path)) {
            return ['profile' => [], 'projects' => [], 'skills_grouped' => []];
        }
        $decoded = json_decode(file_get_contents($path), true);
        return is_array($decoded) ? $decoded : ['profile' => [], 'projects' => [], 'skills_grouped' => []];
    }
}
?>
