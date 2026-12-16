<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type");

include_once 'database.php';
include_once '../class/Message.php';

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    $method = $_SERVER['REQUEST_METHOD'];
    $snapshot = Database::loadSnapshot();
    $messages = $snapshot['messages'] ?? [];

    switch ($method) {
        case 'GET':
            $unread = count(array_filter($messages, function ($m) { return empty($m['is_read']); }));
            echo json_encode(["status" => "success", "unread_count" => $unread, "messages" => $messages]);
            break;

        case 'POST':
            $data = json_decode(file_get_contents("php://input"), true);
            if (!$data || !isset($data['name'], $data['email'], $data['message'])) {
                echo json_encode(["status" => "error", "message" => "Name, Email, and Message are required."]);
                exit;
            }
            $maxId = 0;
            foreach ($messages as $m) {
                if ((int)$m['id'] > $maxId) $maxId = (int)$m['id'];
            }
            $messages[] = [
                'id' => $maxId + 1,
                'name' => $data['name'],
                'email' => $data['email'],
                'subject' => $data['subject'] ?? 'Website Inquiry',
                'message' => $data['message'],
                'is_read' => 0,
                'created_at' => date('Y-m-d H:i:s')
            ];
            $snapshot['messages'] = $messages;
            echo json_encode(Database::saveSnapshot($snapshot)
                ? ["status" => "success", "message" => "Thank you! Your message has been sent successfully."]
                : ["status" => "error", "message" => "Failed to save message."]);
            break;

        case 'PUT':
            $data = json_decode(file_get_contents("php://input"), true);
            $id = $data['id'] ?? $_GET['id'] ?? null;
            if (!$id) {
                echo json_encode(["status" => "error", "message" => "Missing message ID"]);
                exit;
            }
            foreach ($messages as &$m) {
                if ((int)$m['id'] === (int)$id) {
                    $m['is_read'] = 1;
                }
            }
            unset($m);
            $snapshot['messages'] = $messages;
            echo json_encode(Database::saveSnapshot($snapshot)
                ? ["status" => "success", "message" => "Message marked as read"]
                : ["status" => "error", "message" => "Failed to update message."]);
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
            $messages = array_values(array_filter($messages, function ($m) use ($id) {
                return (int)$m['id'] !== (int)$id;
            }));
            $snapshot['messages'] = $messages;
            echo json_encode(Database::saveSnapshot($snapshot)
                ? ["status" => "success", "message" => "Message deleted"]
                : ["status" => "error", "message" => "Failed to delete message."]);
            break;

        default:
            echo json_encode(["status" => "error", "message" => "Method not allowed"]);
    }
    exit;
}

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
