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
    echo json_encode(["status" => "error", "message" => "Database connection failed"]);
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
