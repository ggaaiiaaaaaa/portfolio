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
                $res = Database::supabaseRequest('GET', 'messages?select=*&order=created_at.desc');
                $rows = $res['data'] ?? [];
                $unread = count(array_filter($rows, function ($m) { return empty($m['is_read']); }));
                echo json_encode($res['ok']
                    ? ["status" => "success", "unread_count" => $unread, "messages" => $rows]
                    : ["status" => "error", "message" => $res['error'] ?? "Failed to fetch messages"]);
                break;

            case 'POST':
                $data = json_decode(file_get_contents("php://input"), true);
                if (!$data || !isset($data['name'], $data['email'], $data['message'])) {
                    echo json_encode(["status" => "error", "message" => "Name, Email, and Message are required."]);
                    exit;
                }
                $payload = [
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'subject' => $data['subject'] ?? 'Website Inquiry',
                    'message' => $data['message'],
                    'is_read' => 0
                ];
                $res = Database::supabaseRequest('POST', 'messages', $payload, 'return=representation');
                echo json_encode($res['ok']
                    ? ["status" => "success", "message" => "Thank you! Your message has been sent successfully."]
                    : ["status" => "error", "message" => $res['error'] ?? "Failed to send message."]);
                break;

            case 'PUT':
                $data = json_decode(file_get_contents("php://input"), true);
                $id = $data['id'] ?? $_GET['id'] ?? null;
                if (!$id) {
                    echo json_encode(["status" => "error", "message" => "Missing message ID"]);
                    exit;
                }
                $res = Database::supabaseRequest('PATCH', 'messages?id=eq.' . (int)$id, ['is_read' => 1], 'return=representation');
                echo json_encode($res['ok'] && !empty($res['data'])
                    ? ["status" => "success", "message" => "Message marked as read"]
                    : ["status" => "error", "message" => $res['error'] ?? "Message not found"]);
                break;

            case 'DELETE':
                $id = $_GET['id'] ?? null;
                if (!$id) {
                    $data = json_decode(file_get_contents("php://input"), true);
                    $id = $data['id'] ?? null;
                }
                if (!$id) {
                    echo json_encode(["status" => "error", "message" => "Missing message ID"]);
                    exit;
                }
                $res = Database::supabaseRequest('DELETE', 'messages?id=eq.' . (int)$id, null, 'return=representation');
                echo json_encode($res['ok'] && !empty($res['data'])
                    ? ["status" => "success", "message" => "Message deleted"]
                    : ["status" => "error", "message" => $res['error'] ?? "Message not found"]);
                break;

            default:
                echo json_encode(["status" => "error", "message" => "Method not allowed"]);
        }
        exit;
    }

    echo json_encode(["status" => "error", "message" => "Database connection failed"]);
    exit;
}

include_once __DIR__ . '/../class/Message.php';
$messageObj = new Message($db);
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $messages = $messageObj->getAllMessages();
        $unread = $messageObj->getUnreadCount();
        echo json_encode([
            "status" => "success",
            "unread_count" => $unread,
            "messages" => $messages
        ]);
        break;

    case 'POST':
        $data = json_decode(file_get_contents("php://input"), true);
        if (!$data) {
            echo json_encode(["status" => "error", "message" => "Invalid JSON input"]);
            exit;
        }

        if (isset($data['name'], $data['email'], $data['message'])) {
            $subject = $data['subject'] ?? 'Website Inquiry';
            $result = $messageObj->addMessage($data['name'], $data['email'], $subject, $data['message']);
            if ($result) {
                echo json_encode(["status" => "success", "message" => "Thank you! Your message has been sent successfully."]);
            } else {
                echo json_encode(["status" => "error", "message" => "Failed to send message."]);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "Name, Email, and Message are required."]);
        }
        break;

    case 'PUT':
        $data = json_decode(file_get_contents("php://input"), true);
        if (!$data || !isset($data['id'])) {
            echo json_encode(["status" => "error", "message" => "Invalid message ID"]);
            exit;
        }

        $result = $messageObj->markAsRead((int)$data['id']);
        if ($result) {
            echo json_encode(["status" => "success", "message" => "Message marked as read"]);
        } else {
            echo json_encode(["status" => "error", "message" => "Failed to mark message as read"]);
        }
        break;

    case 'DELETE':
        $id = $_GET['id'] ?? null;
        if (!$id) {
            $data = json_decode(file_get_contents("php://input"), true);
            $id = $data['id'] ?? null;
        }

        if ($id) {
            $result = $messageObj->deleteMessage((int)$id);
            if ($result) {
                echo json_encode(["status" => "success", "message" => "Message deleted successfully"]);
            } else {
                echo json_encode(["status" => "error", "message" => "Failed to delete message"]);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "Invalid message ID"]);
        }
        break;

    default:
        echo json_encode(["status" => "error", "message" => "Invalid request method"]);
        break;
}
?>
