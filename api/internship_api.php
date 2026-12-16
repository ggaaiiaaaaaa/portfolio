<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type");

include_once 'database.php';
include_once '../class/Internship.php';

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    echo json_encode(["status" => "error", "message" => "Database connection failed"]);
    exit;
}

$internship = new Internship($db);
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        if (isset($_GET['week'])) {
            $report = $internship->getReportByWeek((int)$_GET['week']);
            if ($report) {
                echo json_encode(["status" => "success", "report" => $report]);
            } else {
                echo json_encode(["status" => "error", "message" => "Week report not found"]);
            }
        } elseif (isset($_GET['id'])) {
            $report = $internship->getReportById((int)$_GET['id']);
            if ($report) {
                echo json_encode(["status" => "success", "report" => $report]);
            } else {
                echo json_encode(["status" => "error", "message" => "Report not found"]);
            }
        } else {
            $reports = $internship->getAllReports();
            $totalHours = $internship->getTotalHours();
            echo json_encode([
                "status" => "success", 
                "total_hours" => $totalHours, 
                "reports" => $reports
            ]);
        }
        break;

    case 'POST':
        $data = json_decode(file_get_contents("php://input"), true);
        if (!$data) {
            echo json_encode(["status" => "error", "message" => "Invalid JSON input"]);
            exit;
        }

        if (isset($data['week_number'], $data['title'], $data['date_range'], $data['hours'])) {
            $skills = $data['skills'] ?? [];
            $milestone = !empty($data['milestone']);
            $activities = $data['activities'] ?? '';
            $accomplishments = $data['accomplishments'] ?? '';
            $challenges = $data['challenges'] ?? '';

            $result = $internship->addReport(
                (int)$data['week_number'],
                $data['title'],
                $data['date_range'],
                (float)$data['hours'],
                $milestone,
                $activities,
                $accomplishments,
                $challenges,
                $skills
            );

            if ($result) {
                echo json_encode(["status" => "success", "message" => "Internship report added successfully", "report_id" => $result]);
            } else {
                echo json_encode(["status" => "error", "message" => "Failed to add internship report"]);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "Missing required fields (week_number, title, date_range, hours)"]);
        }
        break;

    case 'PUT':
        $data = json_decode(file_get_contents("php://input"), true);
        if (!$data) {
            echo json_encode(["status" => "error", "message" => "Invalid JSON input"]);
            exit;
        }

        if (isset($data['id'], $data['week_number'], $data['title'], $data['date_range'], $data['hours'])) {
            $skills = $data['skills'] ?? [];
            $milestone = !empty($data['milestone']);
            $activities = $data['activities'] ?? '';
            $accomplishments = $data['accomplishments'] ?? '';
            $challenges = $data['challenges'] ?? '';

            $result = $internship->updateReport(
                (int)$data['id'],
                (int)$data['week_number'],
                $data['title'],
                $data['date_range'],
                (float)$data['hours'],
                $milestone,
                $activities,
                $accomplishments,
                $challenges,
                $skills
            );

            if ($result) {
                echo json_encode(["status" => "success", "message" => "Internship report updated successfully"]);
            } else {
                echo json_encode(["status" => "error", "message" => "Failed to update internship report"]);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "Missing required fields for report update"]);
        }
        break;

    case 'DELETE':
        $id = $_GET['id'] ?? null;
        if (!$id) {
            $data = json_decode(file_get_contents("php://input"), true);
            $id = $data['id'] ?? null;
        }

        if ($id) {
            $result = $internship->deleteReport((int)$id);
            if ($result) {
                echo json_encode(["status" => "success", "message" => "Internship report deleted successfully"]);
            } else {
                echo json_encode(["status" => "error", "message" => "Failed to delete internship report"]);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "Invalid report ID"]);
        }
        break;

    default:
        echo json_encode(["status" => "error", "message" => "Invalid request method"]);
        break;
}
?>
