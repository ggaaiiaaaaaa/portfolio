<?php
/**
 * Project Repository - Demonstrates Query Optimization & Relational Aggregation
 */

declare(strict_types=1);

namespace Portfolio\Repositories;

use Portfolio\Database;
use PDO;

class ProjectRepository {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Optimized Query: Solves N+1 query problem by combining projects and tags
     * in a single query using LEFT JOIN, GROUP_CONCAT, and GROUP BY on clustered index
     */
    public function getAll(bool $onlyFeatured = false, ?string $type = null, ?string $search = null): array {
        $params = [];
        $whereClauses = [];

        if ($onlyFeatured) {
            $whereClauses[] = "p.is_featured = 1";
        }

        if ($type !== null && $type !== 'All' && $type !== '') {
            $whereClauses[] = "p.project_type = :type";
            $params[':type'] = $type;
        }

        if ($search !== null && trim($search) !== '') {
            $whereClauses[] = "(p.title LIKE :search OR p.description LIKE :searchDesc)";
            $params[':search'] = '%' . trim($search) . '%';
            $params[':searchDesc'] = '%' . trim($search) . '%';
        }

        $whereSql = !empty($whereClauses) ? "WHERE " . implode(" AND ", $whereClauses) : "";

        $sql = "
            SELECT 
                p.id, 
                p.title, 
                p.slug, 
                p.project_type, 
                p.description, 
                p.repo_url, 
                p.live_url, 
                p.icon_svg, 
                p.is_featured, 
                p.views_count, 
                p.display_order,
                p.created_at,
                GROUP_CONCAT(pt.tag_name ORDER BY pt.id ASC SEPARATOR '||') AS tags_list
            FROM projects p
            LEFT JOIN project_tags pt ON p.id = pt.project_id
            {$whereSql}
            GROUP BY p.id
            ORDER BY p.display_order ASC, p.id ASC
        ";

        $rows = $this->db->fetchAll($sql, $params);

        foreach ($rows as &$row) {
            $row['tags'] = !empty($row['tags_list']) ? explode('||', $row['tags_list']) : [];
            unset($row['tags_list']);
        }

        return $rows;
    }

    public function getById(int $id): ?array {
        $sql = "
            SELECT 
                p.*,
                GROUP_CONCAT(pt.tag_name ORDER BY pt.id ASC SEPARATOR '||') AS tags_list
            FROM projects p
            LEFT JOIN project_tags pt ON p.id = pt.project_id
            WHERE p.id = ?
            GROUP BY p.id
            LIMIT 1
        ";

        $row = $this->db->fetchOne($sql, [$id]);
        if (!$row) {
            return null;
        }

        $row['tags'] = !empty($row['tags_list']) ? explode('||', $row['tags_list']) : [];
        unset($row['tags_list']);
        return $row;
    }

    public function create(array $data, array $tags = []): int {
        $sql = "INSERT INTO projects (
            title, slug, project_type, description, repo_url, live_url, is_featured, display_order
        ) VALUES (:title, :slug, :type, :desc, :repo, :live, :featured, :order)";

        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $data['title'])));

        $this->db->executeQuery($sql, [
            ':title'    => $data['title'],
            ':slug'     => $slug . '-' . time(),
            ':type'     => $data['project_type'],
            ':desc'     => $data['description'],
            ':repo'     => $data['repo_url'] ?? '',
            ':live'     => $data['live_url'] ?? '',
            ':featured' => isset($data['is_featured']) ? (int)$data['is_featured'] : 1,
            ':order'    => isset($data['display_order']) ? (int)$data['display_order'] : 0,
        ]);

        $projectId = $this->db->lastInsertId();
        $this->syncTags($projectId, $tags);

        return $projectId;
    }

    public function update(int $id, array $data, array $tags = []): bool {
        $sql = "UPDATE projects SET 
            title = :title,
            project_type = :type,
            description = :desc,
            repo_url = :repo,
            live_url = :live,
            is_featured = :featured,
            display_order = :order
            WHERE id = :id";

        $this->db->executeQuery($sql, [
            ':title'    => $data['title'],
            ':type'     => $data['project_type'],
            ':desc'     => $data['description'],
            ':repo'     => $data['repo_url'] ?? '',
            ':live'     => $data['live_url'] ?? '',
            ':featured' => isset($data['is_featured']) ? (int)$data['is_featured'] : 1,
            ':order'    => isset($data['display_order']) ? (int)$data['display_order'] : 0,
            ':id'       => $id
        ]);

        $this->syncTags($id, $tags);
        return true;
    }

    public function delete(int $id): bool {
        $stmt = $this->db->executeQuery("DELETE FROM projects WHERE id = ?", [$id]);
        return $stmt->rowCount() > 0;
    }

    public function incrementViews(int $id): void {
        $this->db->executeQuery("UPDATE projects SET views_count = views_count + 1 WHERE id = ?", [$id]);
    }

    private function syncTags(int $projectId, array $tags): void {
        // Atomic tag synchronization
        $this->db->executeQuery("DELETE FROM project_tags WHERE project_id = ?", [$projectId]);
        if (!empty($tags)) {
            $stmt = $this->db->getConnection()->prepare("INSERT INTO project_tags (project_id, tag_name) VALUES (?, ?)");
            foreach ($tags as $tag) {
                $trimmed = trim($tag);
                if ($trimmed !== '') {
                    $stmt->execute([$projectId, $trimmed]);
                }
            }
        }
    }

    /**
     * Diagnostic method for SQL EXPLAIN visualization
     */
    public function explainProjectFilter(string $category): array {
        $sql = "
            SELECT p.id, p.title, p.project_type, pt.tag_name 
            FROM projects p
            JOIN project_tags pt ON p.id = pt.project_id
            WHERE p.project_type = ?
        ";
        return $this->db->explainQuery($sql, [$category]);
    }
}
