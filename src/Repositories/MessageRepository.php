<?php
/**
 * Message Repository - Manages Contact Submissions & Inquiry Messages
 */

declare(strict_types=1);

namespace Portfolio\Repositories;

use Portfolio\Database;
use PDO;

class MessageRepository {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function create(array $data): int {
        $sql = "INSERT INTO messages (name, email, subject, message, ip_address) 
                VALUES (:name, :email, :subject, :message, :ip)";

        $this->db->executeQuery($sql, [
            ':name'    => strip_tags(trim($data['name'])),
            ':email'   => filter_var(trim($data['email']), FILTER_SANITIZE_EMAIL),
            ':subject' => strip_tags(trim($data['subject'] ?? 'General Inquiry')),
            ':message' => strip_tags(trim($data['message'])),
            ':ip'      => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
        ]);

        return $this->db->lastInsertId();
    }

    public function getAll(int $limit = 50, int $offset = 0): array {
        // Leverages composite index `idx_is_read_created`
        $sql = "SELECT * FROM messages ORDER BY is_read ASC, created_at DESC LIMIT :limit OFFSET :offset";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getUnreadCount(): int {
        $row = $this->db->fetchOne("SELECT COUNT(*) AS count FROM messages WHERE is_read = 0");
        return (int)($row['count'] ?? 0);
    }

    public function markAsRead(int $id): bool {
        $stmt = $this->db->executeQuery("UPDATE messages SET is_read = 1 WHERE id = ?", [$id]);
        return $stmt->rowCount() > 0;
    }

    public function delete(int $id): bool {
        $stmt = $this->db->executeQuery("DELETE FROM messages WHERE id = ?", [$id]);
        return $stmt->rowCount() > 0;
    }
}
