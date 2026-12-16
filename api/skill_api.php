<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type");

include_once 'database.php';
include_once '../class/Skill.php';

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    $method = $_SERVER['REQUEST_METHOD'];
    $snapshot = Database::loadSnapshot();
    $grouped = $snapshot['skills_grouped'] ?? [];

    switch ($method) {
        case 'GET':
            if (isset($_GET['grouped'])) {
                echo json_encode(["status" => "success", "categories" => $grouped]);
            } else {
                $flat = [];
                foreach ($grouped as $list) {
                    foreach ($list as $item) {
                        $flat[] = $item;
                    }
                }
                if (isset($_GET['id'])) {
                    $found = null;
                    foreach ($flat as $s) {
                        if ((int)$s['id'] === (int)$_GET['id']) {
                            $found = $s;
                            break;
                        }
                    }
                    echo json_encode($found ? ["status" => "success", "skill" => $found] : ["status" => "error", "message" => "Skill not found"]);
                } else {
                    echo json_encode(["status" => "success", "skills" => $flat]);
                }
            }
            break;

        case 'POST':
            $data = json_decode(file_get_contents("php://input"), true);
            if (!$data || !isset($data['name'], $data['category'])) {
                echo json_encode(["status" => "error", "message" => "Missing required fields (name, category)"]);
                exit;
            }
            $maxId = 0;
            foreach ($grouped as $list) {
                foreach ($list as $s) {
                    if ((int)$s['id'] > $maxId) $maxId = (int)$s['id'];
                }
            }
            $newId = $maxId + 1;
            $cat = $data['category'];
            if (!isset($grouped[$cat])) $grouped[$cat] = [];
            $grouped[$cat][] = [
                'id' => $newId,
                'name' => $data['name'],
                'category' => $cat,
                'proficiency' => isset($data['proficiency']) ? (int)$data['proficiency'] : 80,
                'display_order' => isset($data['display_order']) ? (int)$data['display_order'] : $newId
            ];
            $snapshot['skills_grouped'] = $grouped;
            echo json_encode(Database::saveSnapshot($snapshot)
                ? ["status" => "success", "message" => "Skill added successfully", "skill_id" => $newId]
                : ["status" => "error", "message" => "Failed to save to JSONBin."]);
            break;

        case 'PUT':
            $data = json_decode(file_get_contents("php://input"), true);
            if (!$data || !isset($data['id'], $data['name'], $data['category'])) {
                echo json_encode(["status" => "error", "message" => "Missing required fields (id, name, category)"]);
                exit;
            }
            $updated = false;
            foreach ($grouped as $catName => &$list) {
                foreach ($list as &$s) {
                    if ((int)$s['id'] === (int)$data['id']) {
                        $s['name'] = $data['name'];
                        $s['category'] = $data['category'];
                        if (isset($data['proficiency'])) $s['proficiency'] = (int)$data['proficiency'];
                        $updated = true;
                        break 2;
                    }
                }
            }
            unset($list, $s);
            if (!$updated) {
                echo json_encode(["status" => "error", "message" => "Skill not found"]);
                exit;
            }
            $snapshot['skills_grouped'] = $grouped;
            echo json_encode(Database::saveSnapshot($snapshot)
                ? ["status" => "success", "message" => "Skill updated successfully"]
                : ["status" => "error", "message" => "Failed to save to JSONBin."]);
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
            $deleted = false;
            foreach ($grouped as $catName => $list) {
                $filtered = array_values(array_filter($list, function ($s) use ($id) {
                    return (int)$s['id'] !== (int)$id;
                }));
                if (count($filtered) !== count($list)) {
                    $deleted = true;
                    $grouped[$catName] = $filtered;
                }
            }
            if (!$deleted) {
                echo json_encode(["status" => "error", "message" => "Skill not found"]);
                exit;
            }
            $snapshot['skills_grouped'] = $grouped;
            echo json_encode(Database::saveSnapshot($snapshot)
                ? ["status" => "success", "message" => "Skill deleted successfully"]
                : ["status" => "error", "message" => "Failed to save to JSONBin."]);
            break;

        default:
            echo json_encode(["status" => "error", "message" => "Method not allowed"]);
    }
    exit;
}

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
