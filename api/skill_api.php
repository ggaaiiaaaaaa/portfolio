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
                    $res = Database::supabaseRequest('GET', 'skills?id=eq.' . (int)$_GET['id'] . '&select=*');
                    $row = $res['data'][0] ?? null;
                    echo json_encode($row ? ["status" => "success", "skill" => $row] : ["status" => "error", "message" => "Skill not found"]);
                } else {
                    $res = Database::supabaseRequest('GET', 'skills?select=*&order=display_order.asc,id.asc');
                    if (!$res['ok']) {
                        echo json_encode(["status" => "error", "message" => $res['error'] ?? "Failed to fetch skills"]);
                        exit;
                    }
                    $rows = $res['data'] ?? [];
                    if (isset($_GET['grouped'])) {
                        $grouped = [];
                        foreach ($rows as $s) {
                            $grouped[$s['category'] ?? 'Other'][] = $s;
                        }
                        echo json_encode(["status" => "success", "categories" => $grouped]);
                    } else {
                        echo json_encode(["status" => "success", "skills" => $rows]);
                    }
                }
                break;

            case 'POST':
                $data = json_decode(file_get_contents("php://input"), true);
                if (!$data || !isset($data['name'], $data['category'])) {
                    echo json_encode(["status" => "error", "message" => "Missing required fields (name, category)"]);
                    exit;
                }
                $payload = [
                    'name' => $data['name'],
                    'category' => $data['category'],
                    'proficiency' => isset($data['proficiency']) ? (int)$data['proficiency'] : 80,
                    'display_order' => isset($data['display_order']) ? (int)$data['display_order'] : 0
                ];
                $res = Database::supabaseRequest('POST', 'skills', $payload, 'return=representation');
                echo json_encode($res['ok'] && !empty($res['data'][0])
                    ? ["status" => "success", "message" => "Skill added successfully", "skill_id" => $res['data'][0]['id']]
                    : ["status" => "error", "message" => $res['error'] ?? "Failed to add skill"]);
                break;

            case 'PUT':
                $data = json_decode(file_get_contents("php://input"), true);
                if (!$data || !isset($data['id'], $data['name'], $data['category'])) {
                    echo json_encode(["status" => "error", "message" => "Missing required fields (id, name, category)"]);
                    exit;
                }
                $payload = ['name' => $data['name'], 'category' => $data['category']];
                if (isset($data['proficiency'])) $payload['proficiency'] = (int)$data['proficiency'];
                $res = Database::supabaseRequest('PATCH', 'skills?id=eq.' . (int)$data['id'], $payload, 'return=representation');
                echo json_encode($res['ok'] && !empty($res['data'])
                    ? ["status" => "success", "message" => "Skill updated successfully"]
                    : ["status" => "error", "message" => $res['error'] ?? "Skill not found"]);
                break;

            case 'DELETE':
                $id = $_GET['id'] ?? null;
                if (!$id) {
                    $data = json_decode(file_get_contents("php://input"), true);
                    $id = $data['id'] ?? null;
                }
                if (!$id) {
                    echo json_encode(["status" => "error", "message" => "Missing skill ID"]);
                    exit;
                }
                $res = Database::supabaseRequest('DELETE', 'skills?id=eq.' . (int)$id, null, 'return=representation');
                echo json_encode($res['ok'] && !empty($res['data'])
                    ? ["status" => "success", "message" => "Skill deleted successfully"]
                    : ["status" => "error", "message" => $res['error'] ?? "Skill not found"]);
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
    $grouped = $snapshot['skills_grouped'] ?? [];
    if (isset($_GET['grouped'])) {
        echo json_encode(["status" => "success", "categories" => $grouped]);
    } else {
        $flat = [];
        foreach ($grouped as $list) {
            foreach ($list as $item) {
                $flat[] = $item;
            }
        }
        echo json_encode(["status" => "success", "skills" => $flat]);
    }
    exit;
}

include_once __DIR__ . '/../class/Skill.php';
$skill = new Skill($db);
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        if (isset($_GET['id'])) {
            $data = $skill->getSkillById($_GET['id']);
            if ($data) {
                echo json_encode(["status" => "success", "skill" => $data]);
            } else {
                echo json_encode(["status" => "error", "message" => "Skill not found"]);
            }
        } elseif (isset($_GET['grouped'])) {
            $grouped = $skill->getSkillsGrouped();
            echo json_encode(["status" => "success", "categories" => $grouped]);
        } else {
            $skills = $skill->getAllSkills();
            echo json_encode(["status" => "success", "skills" => $skills]);
        }
        break;

    case 'POST':
        $data = json_decode(file_get_contents("php://input"), true);
        if (!$data) {
            echo json_encode(["status" => "error", "message" => "Invalid JSON input"]);
            exit;
        }

        if (isset($data['name'], $data['category'], $data['proficiency'])) {
            $order = isset($data['display_order']) ? (int)$data['display_order'] : 0;
            $result = $skill->addSkill($data['name'], $data['category'], (int)$data['proficiency'], $order);
            if ($result) {
                echo json_encode(["status" => "success", "message" => "Skill added successfully", "skill_id" => $result]);
            } else {
                echo json_encode(["status" => "error", "message" => "Failed to add skill"]);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "Missing required fields (name, category, proficiency)"]);
        }
        break;

    case 'PUT':
        $data = json_decode(file_get_contents("php://input"), true);
        if (!$data) {
            echo json_encode(["status" => "error", "message" => "Invalid JSON input"]);
            exit;
        }

        if (isset($data['id'], $data['name'], $data['category'], $data['proficiency'])) {
            $order = isset($data['display_order']) ? (int)$data['display_order'] : 0;
            $result = $skill->updateSkill((int)$data['id'], $data['name'], $data['category'], (int)$data['proficiency'], $order);
            if ($result) {
                echo json_encode(["status" => "success", "message" => "Skill updated successfully"]);
            } else {
                echo json_encode(["status" => "error", "message" => "Failed to update skill"]);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "Missing required fields for skill update"]);
        }
        break;

    case 'DELETE':
        $id = $_GET['id'] ?? null;
        if (!$id) {
            $data = json_decode(file_get_contents("php://input"), true);
            $id = $data['id'] ?? null;
        }

        if ($id) {
            $result = $skill->deleteSkill((int)$id);
            if ($result) {
                echo json_encode(["status" => "success", "message" => "Skill deleted successfully"]);
            } else {
                echo json_encode(["status" => "error", "message" => "Failed to delete skill"]);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "Invalid skill ID"]);
        }
        break;

    default:
        echo json_encode(["status" => "error", "message" => "Invalid request method"]);
        break;
}
?>
