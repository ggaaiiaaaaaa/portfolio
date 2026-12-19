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
        if ($method === 'GET') {
            $res = Database::supabaseRequest('GET', 'profile?select=*&order=id.asc&limit=1');
            echo json_encode($res['ok']
                ? ["status" => "success", "profile" => $res['data'][0] ?? [], "certifications" => []]
                : ["status" => "error", "message" => $res['error'] ?? "Failed to fetch profile"]);
            exit;
        }
        if ($method === 'PUT' || $method === 'POST') {
            $data = json_decode(file_get_contents("php://input"), true);
            if (!$data) {
                echo json_encode(["status" => "error", "message" => "Invalid JSON input"]);
                exit;
            }
            unset($data['id'], $data['created_at']);
            $data['updated_at'] = date('c');
            $res = Database::supabaseRequest('PATCH', 'profile?id=eq.1', $data, 'return=representation');
            echo json_encode($res['ok']
                ? ["status" => "success", "message" => "Profile updated successfully", "profile" => $res['data'][0] ?? []]
                : ["status" => "error", "message" => $res['error'] ?? "Failed to update profile"]);
            exit;
        }
        echo json_encode(["status" => "error", "message" => "Method not allowed"]);
        exit;
    }

    if ($method !== 'GET') {
        echo json_encode(["status" => "error", "message" => "Read-only mode without database"]);
        exit;
    }
    $snapshot = Database::loadSnapshot();
    echo json_encode([
        "status" => "success",
        "profile" => $snapshot['profile'] ?? [],
        "certifications" => []
    ]);
    exit;
}

include_once __DIR__ . '/../class/Profile.php';
$profile = new Profile($db);
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $profData = $profile->getProfile();
        $certs = $profile->getCertifications();
        echo json_encode([
            "status" => "success",
            "profile" => $profData,
            "certifications" => $certs
        ]);
        break;

    case 'PUT':
    case 'POST':
        $data = json_decode(file_get_contents("php://input"), true);
        if (!$data) {
            echo json_encode(["status" => "error", "message" => "Invalid JSON input"]);
            exit;
        }

        // Action check for certification operations
        if (isset($data['action']) && $data['action'] === 'add_cert') {
            if (isset($data['title'], $data['organization'], $data['year'])) {
                $order = isset($data['display_order']) ? (int)$data['display_order'] : 0;
                $res = $profile->addCertification($data['title'], $data['organization'], $data['year'], $order);
                if ($res) {
                    echo json_encode(["status" => "success", "message" => "Certification added successfully"]);
                } else {
                    echo json_encode(["status" => "error", "message" => "Failed to add certification"]);
                }
            } else {
                echo json_encode(["status" => "error", "message" => "Missing certification details"]);
            }
            exit;
        }

        // Update profile
        if (isset($data['id'], $data['full_name'], $data['headline'], $data['email'])) {
            $result = $profile->updateProfile(
                (int)$data['id'],
                $data['full_name'],
                $data['headline'],
                $data['sub_headline'] ?? '',
                $data['bio'] ?? '',
                $data['university'] ?? '',
                $data['degree'] ?? '',
                $data['location'] ?? '',
                $data['email'],
                $data['phone'] ?? '',
                $data['linkedin_url'] ?? '',
                $data['github_url'] ?? '',
                $data['company'] ?? 'ITMonsters Production Co.',
                $data['role_intern'] ?? 'Intern',
                $data['intern_project'] ?? 'Kings Group Website Redesign',
                isset($data['site_content']) ? (is_string($data['site_content']) ? $data['site_content'] : json_encode($data['site_content'], JSON_UNESCAPED_SLASHES)) : null
            );

            if ($result) {
                echo json_encode(["status" => "success", "message" => "Profile updated successfully"]);
            } else {
                echo json_encode(["status" => "error", "message" => "Failed to update profile"]);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "Missing required profile fields (id, full_name, headline, email)"]);
        }
        break;

    case 'DELETE':
        // Delete certification
        $certId = $_GET['cert_id'] ?? null;
        if (!$certId) {
            $data = json_decode(file_get_contents("php://input"), true);
            $certId = $data['cert_id'] ?? null;
        }

        if ($certId) {
            $result = $profile->deleteCertification((int)$certId);
            if ($result) {
                echo json_encode(["status" => "success", "message" => "Certification removed successfully"]);
            } else {
                echo json_encode(["status" => "error", "message" => "Failed to remove certification"]);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "Invalid certification ID"]);
        }
        break;

    default:
        echo json_encode(["status" => "error", "message" => "Invalid request method"]);
        break;
}
?>
