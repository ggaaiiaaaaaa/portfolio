<?php
/**
 * Profile Repository - Manages Resume bio, contact info, and credentials
 */

declare(strict_types=1);

namespace Portfolio\Repositories;

use Portfolio\Database;
use PDO;

class ProfileRepository {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function getProfile(): ?array {
        return $this->db->fetchOne("SELECT * FROM profile ORDER BY id ASC LIMIT 1");
    }

    public function updateProfile(array $data): bool {
        $sql = "UPDATE profile SET 
            full_name = :full_name,
            headline = :headline,
            sub_headline = :sub_headline,
            bio = :bio,
            university = :university,
            degree = :degree,
            location = :location,
            email = :email,
            phone = :phone,
            linkedin_url = :linkedin_url,
            github_url = :github_url,
            company = :company,
            role_intern = :role_intern,
            intern_project = :intern_project
            WHERE id = :id";

        $stmt = $this->db->executeQuery($sql, [
            ':full_name'      => $data['full_name'],
            ':headline'       => $data['headline'],
            ':sub_headline'   => $data['sub_headline'],
            ':bio'            => $data['bio'],
            ':university'     => $data['university'],
            ':degree'         => $data['degree'],
            ':location'       => $data['location'],
            ':email'          => $data['email'],
            ':phone'          => $data['phone'] ?? null,
            ':linkedin_url'   => $data['linkedin_url'] ?? null,
            ':github_url'     => $data['github_url'] ?? null,
            ':company'        => $data['company'] ?? 'ITMonsters Production Co.',
            ':role_intern'    => $data['role_intern'] ?? 'Intern',
            ':intern_project' => $data['intern_project'] ?? 'Kings Group Website Redesign',
            ':id'             => $data['id'] ?? 1
        ]);

        return $stmt->rowCount() >= 0;
    }

    public function getCertifications(): array {
        return $this->db->fetchAll("SELECT * FROM certifications ORDER BY display_order ASC, id ASC");
    }

    public function addCertification(string $title, string $organization, string $year, int $order = 0): int {
        $sql = "INSERT INTO certifications (title, organization, year, display_order) VALUES (?, ?, ?, ?)";
        $this->db->executeQuery($sql, [$title, $organization, $year, $order]);
        return $this->db->lastInsertId();
    }

    public function deleteCertification(int $id): bool {
        $stmt = $this->db->executeQuery("DELETE FROM certifications WHERE id = ?", [$id]);
        return $stmt->rowCount() > 0;
    }
}
