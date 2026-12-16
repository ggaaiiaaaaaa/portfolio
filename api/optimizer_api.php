<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type");

include_once __DIR__ . '/database.php';

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    if (Database::hasSupabase()) {
        $proj = Database::supabaseRequest('GET', 'projects?select=id');
        $skill = Database::supabaseRequest('GET', 'skills?select=id');
        $msg = Database::supabaseRequest('GET', 'messages?select=id');
        echo json_encode([
            "status" => "success",
            "stats" => [
                "projects" => ["count" => count($proj['data'] ?? [])],
                "skills" => ["count" => count($skill['data'] ?? [])],
                "messages" => ["count" => count($msg['data'] ?? [])]
            ]
        ]);
        exit;
    }
    echo json_encode(["status" => "error", "message" => "Database connection failed"]);
    exit;
}

include_once __DIR__ . '/../class/QueryOptimizer.php';
$optimizer = new QueryOptimizer($db);
$action = $_GET['action'] ?? 'stats';

switch ($action) {
    case 'stats':
        $stats = $optimizer->getDatabaseStats();
        echo json_encode(["status" => "success", "stats" => $stats]);
        break;

    case 'indexes':
        $indexes = $optimizer->getTableIndexes();
        echo json_encode(["status" => "success", "indexes" => $indexes]);
        break;

    case 'benchmark':
        $scenario = $_GET['scenario'] ?? 'projects';
        $result = $optimizer->runBenchmark($scenario);
        echo json_encode(["status" => "success", "benchmark" => $result]);
        break;

    case 'explain':
        $sql = $_GET['sql'] ?? "SELECT p.id, p.title, pt.tag_name FROM projects p JOIN project_tags pt ON p.id = pt.project_id WHERE p.project_type = 'Full Stack'";
        $result = $optimizer->explainQuery($sql);
        echo json_encode(["status" => "success", "analysis" => $result]);
        break;

    default:
        echo json_encode(["status" => "error", "message" => "Invalid optimizer action"]);
        break;
}
?>
