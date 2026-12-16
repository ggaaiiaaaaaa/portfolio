<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type");

include_once 'database.php';
include_once '../class/Project.php';

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    $method = $_SERVER['REQUEST_METHOD'];
    $snapshot = Database::loadSnapshot();
    $items = $snapshot['projects'] ?? [];

    switch ($method) {
        case 'GET':
            if (isset($_GET['id'])) {
                $found = null;
                foreach ($items as $p) {
                    if ((int)$p['id'] === (int)$_GET['id']) {
                        $found = $p;
                        break;
                    }
                }
                echo json_encode($found ? ["status" => "success", "project" => $found] : ["status" => "error", "message" => "Project not found"]);
            } else {
                $type = $_GET['type'] ?? null;
                $search = $_GET['search'] ?? null;
                $filtered = array_values(array_filter($items, function ($p) use ($type, $search) {
                    if (!empty($type) && $type !== 'All' && ($p['project_type'] ?? '') !== $type) {
                        return false;
                    }
                    if (!empty($search)) {
                        $hay = strtolower(($p['title'] ?? '') . ' ' . ($p['description'] ?? ''));
                        if (strpos($hay, strtolower($search)) === false) {
                            return false;
                        }
                    }
                    return true;
                }));
                echo json_encode(["status" => "success", "projects" => $filtered]);
            }
            break;

        case 'POST':
            $data = json_decode(file_get_contents("php://input"), true);
            if (!$data || !isset($data['title'], $data['project_type'], $data['description'])) {
                echo json_encode(["status" => "error", "message" => "Missing required project fields (title, project_type, description)"]);
                exit;
            }
            $maxId = 0;
            foreach ($items as $p) {
                if ((int)$p['id'] > $maxId) $maxId = (int)$p['id'];
            }
            $newId = $maxId + 1;
            $tags = isset($data['tags']) ? (is_array($data['tags']) ? $data['tags'] : array_map('trim', explode(',', $data['tags']))) : [];
            $newProject = [
                'id' => $newId,
                'title' => $data['title'],
                'slug' => strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $data['title']))) . '-' . time(),
                'project_type' => $data['project_type'],
                'description' => $data['description'],
                'repo_url' => $data['repo_url'] ?? '#',
                'live_url' => $data['live_url'] ?? '#',
                'image_url' => $data['image_url'] ?? null,
                'icon_svg' => null,
                'is_featured' => isset($data['is_featured']) ? (int)$data['is_featured'] : 1,
                'views_count' => 0,
                'display_order' => isset($data['display_order']) ? (int)$data['display_order'] : ($newId),
                'created_at' => date('Y-m-d H:i:s'),
                'tags' => array_values(array_filter($tags))
            ];
            $items[] = $newProject;
            $snapshot['projects'] = $items;
            if (Database::saveSnapshot($snapshot)) {
                echo json_encode(["status" => "success", "message" => "Project added successfully", "project_id" => $newId, "project" => $newProject]);
            } else {
                echo json_encode(["status" => "error", "message" => "Failed to save to JSONBin. Check JSONBIN_BIN_ID and JSONBIN_MASTER_KEY."]);
            }
            break;

        case 'PUT':
            $data = json_decode(file_get_contents("php://input"), true);
            if (!$data || !isset($data['id'], $data['title'], $data['project_type'], $data['description'])) {
                echo json_encode(["status" => "error", "message" => "Missing required fields for update"]);
                exit;
            }
            $updated = false;
            $tags = isset($data['tags']) ? (is_array($data['tags']) ? $data['tags'] : array_map('trim', explode(',', $data['tags']))) : null;
            foreach ($items as &$p) {
                if ((int)$p['id'] === (int)$data['id']) {
                    $p['title'] = $data['title'];
                    $p['project_type'] = $data['project_type'];
                    $p['description'] = $data['description'];
                    if (isset($data['repo_url'])) $p['repo_url'] = $data['repo_url'];
                    if (isset($data['live_url'])) $p['live_url'] = $data['live_url'];
                    if (isset($data['image_url'])) $p['image_url'] = $data['image_url'];
                    if (isset($data['is_featured'])) $p['is_featured'] = (int)$data['is_featured'];
                    if (isset($data['display_order'])) $p['display_order'] = (int)$data['display_order'];
                    if ($tags !== null) $p['tags'] = array_values(array_filter($tags));
                    $updated = true;
                    break;
                }
            }
            unset($p);
            if (!$updated) {
                echo json_encode(["status" => "error", "message" => "Project not found"]);
                exit;
            }
            $snapshot['projects'] = $items;
            if (Database::saveSnapshot($snapshot)) {
                echo json_encode(["status" => "success", "message" => "Project updated successfully"]);
            } else {
                echo json_encode(["status" => "error", "message" => "Failed to save to JSONBin."]);
            }
            break;

        case 'DELETE':
            $id = $_GET['id'] ?? null;
            if (!$id) {
                $data = json_decode(file_get_contents("php://input"), true);
                $id = $data['id'] ?? null;
            }
            if (!$id) {
                echo json_encode(["status" => "error", "message" => "Missing project ID"]);
                exit;
            }
            $before = count($items);
            $items = array_values(array_filter($items, function ($p) use ($id) {
                return (int)$p['id'] !== (int)$id;
            }));
            if (count($items) === $before) {
                echo json_encode(["status" => "error", "message" => "Project not found"]);
                exit;
            }
            $snapshot['projects'] = $items;
            if (Database::saveSnapshot($snapshot)) {
                echo json_encode(["status" => "success", "message" => "Project deleted successfully"]);
            } else {
                echo json_encode(["status" => "error", "message" => "Failed to save to JSONBin."]);
            }
            break;

        default:
            echo json_encode(["status" => "error", "message" => "Method not allowed"]);
    }
    exit;
}

$project = new Project($db);
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        if (isset($_GET['id'])) {
            $data = $project->getProjectById($_GET['id']);
            if ($data) {
                echo json_encode(["status" => "success", "project" => $data]);
            } else {
                echo json_encode(["status" => "error", "message" => "Project not found"]);
            }
        } else {
            $type = $_GET['type'] ?? null;
            $search = $_GET['search'] ?? null;
            $projects = $project->getAllProjects($type, $search);
            echo json_encode(["status" => "success", "projects" => $projects]);
        }
        break;

    case 'POST':
        $data = json_decode(file_get_contents("php://input"), true);
        if (!$data) {
            echo json_encode(["status" => "error", "message" => "Invalid JSON input"]);
            exit;
        }

        if (isset($data['title'], $data['project_type'], $data['description'])) {
            $tags = isset($data['tags']) ? (is_array($data['tags']) ? $data['tags'] : explode(',', $data['tags'])) : [];
            $repo = $data['repo_url'] ?? '';
            $live = $data['live_url'] ?? '';
            $featured = isset($data['is_featured']) ? (int)$data['is_featured'] : 1;
            $order = isset($data['display_order']) ? (int)$data['display_order'] : 0;
            $image = $data['image_url'] ?? null;

            $result = $project->addProject($data['title'], $data['project_type'], $data['description'], $repo, $live, $tags, $featured, $order, $image);
            if ($result) {
                echo json_encode(["status" => "success", "message" => "Project added successfully", "project_id" => $result]);
            } else {
                echo json_encode(["status" => "error", "message" => "Failed to add project"]);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "Missing required project fields (title, project_type, description)"]);
        }
        break;

    case 'PUT':
        $data = json_decode(file_get_contents("php://input"), true);
        if (!$data) {
            echo json_encode(["status" => "error", "message" => "Invalid JSON input"]);
            exit;
        }

        if (isset($data['id'], $data['title'], $data['project_type'], $data['description'])) {
            $tags = isset($data['tags']) ? (is_array($data['tags']) ? $data['tags'] : explode(',', $data['tags'])) : [];
            $repo = $data['repo_url'] ?? '';
            $live = $data['live_url'] ?? '';
            $featured = isset($data['is_featured']) ? (int)$data['is_featured'] : 1;
            $order = isset($data['display_order']) ? (int)$data['display_order'] : 0;
            $image = $data['image_url'] ?? null;

            $result = $project->updateProject($data['id'], $data['title'], $data['project_type'], $data['description'], $repo, $live, $tags, $featured, $order, $image);
            if ($result) {
                echo json_encode(["status" => "success", "message" => "Project updated successfully"]);
            } else {
                echo json_encode(["status" => "error", "message" => "Failed to update project"]);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "Missing required fields for update"]);
        }
        break;

    case 'DELETE':
        $id = $_GET['id'] ?? null;
        if (!$id) {
            $data = json_decode(file_get_contents("php://input"), true);
            $id = $data['id'] ?? null;
        }

        if ($id) {
            $result = $project->deleteProject($id);
            if ($result) {
                echo json_encode(["status" => "success", "message" => "Project deleted successfully"]);
            } else {
                echo json_encode(["status" => "error", "message" => "Failed to delete project"]);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "Invalid project ID"]);
        }
        break;

    default:
        echo json_encode(["status" => "error", "message" => "Invalid request method"]);
        break;
}
?>
