<?php
class Project {
    private $conn;
    private $table = "projects";

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Optimized Query: Uses LEFT JOIN with GROUP_CONCAT to fetch projects and their tags
     * in a single pass instead of N+1 individual queries.
     * Utilizes indexes: idx_project_type, idx_featured_order, idx_proj_tag
     */
    public function getAllProjects($type = null, $search = null) {
        $params = [];
        $where = [];

        if (!empty($type) && $type !== 'All') {
            $where[] = "p.project_type = ?";
            $params[] = $type;
        }

        if (!empty($search)) {
            $where[] = "(p.title LIKE ? OR p.description LIKE ?)";
            $params[] = "%" . $search . "%";
            $params[] = "%" . $search . "%";
        }

        $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

        $query = "
            SELECT 
                p.id, 
                p.title, 
                p.slug, 
                p.project_type, 
                p.description, 
                p.repo_url, 
                p.live_url, 
                p.image_url,
                p.icon_svg, 
                p.is_featured, 
                p.views_count, 
                p.display_order,
                p.created_at,
                GROUP_CONCAT(pt.tag_name ORDER BY pt.id ASC SEPARATOR '||') AS tags_list
            FROM " . $this->table . " p
            LEFT JOIN project_tags pt ON p.id = pt.project_id
            {$whereClause}
            GROUP BY p.id
            ORDER BY p.display_order ASC, p.id ASC
        ";

        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);
        $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($projects as &$p) {
            $p['tags'] = !empty($p['tags_list']) ? explode('||', $p['tags_list']) : [];
            unset($p['tags_list']);
        }

        return $projects;
    }

    public function getProjectById($id) {
        $query = "
            SELECT 
                p.*,
                GROUP_CONCAT(pt.tag_name ORDER BY pt.id ASC SEPARATOR '||') AS tags_list
            FROM " . $this->table . " p
            LEFT JOIN project_tags pt ON p.id = pt.project_id
            WHERE p.id = ?
            GROUP BY p.id
        ";

        $stmt = $this->conn->prepare($query);
        $stmt->execute([$id]);
        $project = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($project) {
            $project['tags'] = !empty($project['tags_list']) ? explode('||', $project['tags_list']) : [];
            unset($project['tags_list']);
        }

        return $project;
    }

    public function addProject($title, $type, $description, $repoUrl, $liveUrl, $tags = [], $isFeatured = 1, $displayOrder = 0, $imageUrl = null) {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title))) . '-' . time();
        $query = "INSERT INTO " . $this->table . " (title, slug, project_type, description, repo_url, live_url, image_url, is_featured, display_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        $result = $stmt->execute([$title, $slug, $type, $description, $repoUrl, $liveUrl, $imageUrl, $isFeatured, $displayOrder]);

        if ($result) {
            $projectId = $this->conn->lastInsertId();
            $this->syncTags($projectId, $tags);
            return $projectId;
        }

        return false;
    }

    public function updateProject($id, $title, $type, $description, $repoUrl, $liveUrl, $tags = [], $isFeatured = 1, $displayOrder = 0, $imageUrl = null) {
        $query = "UPDATE " . $this->table . " SET title = ?, project_type = ?, description = ?, repo_url = ?, live_url = ?, image_url = ?, is_featured = ?, display_order = ? WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $result = $stmt->execute([$title, $type, $description, $repoUrl, $liveUrl, $imageUrl, $isFeatured, $displayOrder, $id]);

        if ($result) {
            $this->syncTags($id, $tags);
            return true;
        }

        return false;
    }

    public function deleteProject($id) {
        $query = "DELETE FROM " . $this->table . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([$id]);
    }

    public function incrementViews($id) {
        $query = "UPDATE " . $this->table . " SET views_count = views_count + 1 WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([$id]);
    }

    private function syncTags($projectId, $tags) {
        $del = $this->conn->prepare("DELETE FROM project_tags WHERE project_id = ?");
        $del->execute([$projectId]);

        if (!empty($tags) && is_array($tags)) {
            $ins = $this->conn->prepare("INSERT INTO project_tags (project_id, tag_name) VALUES (?, ?)");
            foreach ($tags as $tag) {
                $trimmed = trim((string)$tag);
                if ($trimmed !== '') {
                    $ins->execute([$projectId, $trimmed]);
                }
            }
        }
    }
}
?>
