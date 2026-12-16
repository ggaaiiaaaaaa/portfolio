<?php
class Message {
    private $conn;
    private $table = "messages";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getAllMessages() {
        $query = "SELECT * FROM " . $this->table . " ORDER BY is_read ASC, created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getMessageById($id) {
        $query = "SELECT * FROM " . $this->table . " WHERE id = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function addMessage($name, $email, $subject, $message, $ip = null) {
        $query = "INSERT INTO " . $this->table . " (name, email, subject, message, ip_address) VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            strip_tags(trim($name)),
            filter_var(trim($email), FILTER_SANITIZE_EMAIL),
            strip_tags(trim($subject)),
            strip_tags(trim($message)),
            $ip ?? ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1')
        ]);
    }

    public function markAsRead($id) {
        $query = "UPDATE " . $this->table . " SET is_read = 1 WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([$id]);
    }

    public function deleteMessage($id) {
        $query = "DELETE FROM " . $this->table . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([$id]);
    }

    public function getUnreadCount() {
        $query = "SELECT COUNT(*) AS total FROM " . $this->table . " WHERE is_read = 0";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)($row['total'] ?? 0);
    }
}
?>
