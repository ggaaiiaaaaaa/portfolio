<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type");

include_once __DIR__ . '/database.php';

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    $method = $_SERVER['REQUEST_METHOD'];

    if (Database::hasSupabase()) {
        switch ($method) {
            case 'GET':
                if (isset($_GET['id'])) {
                    $res = Database::supabaseRequest('GET', 'projects?id=eq.' . (int)$_GET['id'] . '&select=*');
                    $row = $res['data'][0] ?? null;
                    echo json_encode($row ? ["status" => "success", "project" => $row] : ["status" => "error", "message" => "Project not found"]);
                } else {
                    $res = Database::supabaseRequest('GET', 'projects?select=*&order=display_order.asc,id.asc');
                    if (!$res['ok']) {
                        echo json_encode(["status" => "error", "message" => $res['error'] ?? "Supabase read failed"]);
                        exit;
                    }
                    $items = $res['data'] ?? [];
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
                $tags = isset($data['tags']) ? (is_array($data['tags']) ? $data['tags'] : array_map('trim', explode(',', $data['tags']))) : [];
                $payload = [
                    'title' => $data['title'],
                    'slug' => strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $data['title']))) . '-' . time(),
                    'project_type' => $data['project_type'],
                    'description' => $data['description'],
                    'repo_url' => $data['repo_url'] ?? '#',
                    'live_url' => $data['live_url'] ?? '#',
                    'image_url' => $data['image_url'] ?? null,
                    'is_featured' => isset($data['is_featured']) ? (int)$data['is_featured'] : 1,
                    'display_order' => isset($data['display_order']) ? (int)$data['display_order'] : 0,
                    'tags' => array_values(array_filter($tags))
                ];
                $res = Database::supabaseRequest('POST', 'projects', $payload, 'return=representation');
                if ($res['ok'] && !empty($res['data'][0])) {
                    echo json_encode(["status" => "success", "message" => "Project added successfully", "project_id" => $res['data'][0]['id'], "project" => $res['data'][0]]);
                } else {
                    echo json_encode(["status" => "error", "message" => $res['error'] ?? "Failed to add project"]);
                }
                break;

            case 'PUT':
                $data = json_decode(file_get_contents("php://input"), true);
                if (!$data || !isset($data['id'], $data['title'], $data['project_type'], $data['description'])) {
                    echo json_encode(["status" => "error", "message" => "Missing required fields for update"]);
                    exit;
                }
                $tags = isset($data['tags']) ? (is_array($data['tags']) ? $data['tags'] : array_map('trim', explode(',', $data['tags']))) : null;
                $payload = [
                    'title' => $data['title'],
                    'project_type' => $data['project_type'],
                    'description' => $data['description']
                ];
                if (isset($data['repo_url'])) $payload['repo_url'] = $data['repo_url'];
                if (isset($data['live_url'])) $payload['live_url'] = $data['live_url'];
                if (isset($data['image_url'])) $payload['image_url'] = $data['image_url'];
                if (isset($data['is_featured'])) $payload['is_featured'] = (int)$data['is_featured'];
                if (isset($data['display_order'])) $payload['display_order'] = (int)$data['display_order'];
                if ($tags !== null) $payload['tags'] = array_values(array_filter($tags));

                $res = Database::supabaseRequest('PATCH', 'projects?id=eq.' . (int)$data['id'], $payload, 'return=representation');
                if ($res['ok'] && !empty($res['data'][0])) {
                    echo json_encode(["status" => "success", "message" => "Project updated successfully", "project" => $res['data'][0]]);
                } else {
                    echo json_encode(["status" => "error", "message" => $res['error'] ?? "Project not found or update failed"]);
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
                $res = Database::supabaseRequest('DELETE', 'projects?id=eq.' . (int)$id, null, 'return=representation');
                if ($res['ok'] && !empty($res['data'])) {
                    echo json_encode(["status" => "success", "message" => "Project deleted successfully"]);
                } else {
                    echo json_encode(["status" => "error", "message" => $res['error'] ?? "Project not found"]);
                }
                break;

            default:
                echo json_encode(["status" => "error", "message" => "Method not allowed"]);
        }
        exit;
    }

    if ($method !== 'GET') {
        echo json_encode(["status" => "error", "message" => "Read-only mode without database"]);
        exit;
    }
    $snapshot = Database::loadSnapshot();
    $items = $snapshot['projects'] ?? [];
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
    exit;
}

include_once __DIR__ . '/../class/Project.php';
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
