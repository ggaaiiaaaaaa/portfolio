<?php
class DbTest {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function checkConnection() {
        if ($this->conn) {
            return [
                "status" => "success", 
                "message" => "Database connected successfully",
                "database" => "portfolio_db"
            ];
        } else {
            return [
                "status" => "error", 
                "message" => "Failed to connect to database"
            ];
        }
    }
}
?>
