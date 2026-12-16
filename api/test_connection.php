<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");

include_once __DIR__ . '/database.php';

$database = new Database();
$db = $database->getConnection();

if (!$db && Database::hasSupabase()) {
    $res = Database::supabaseRequest('GET', 'projects?select=id&limit=1');
    echo json_encode($res['ok']
        ? ["status" => "success", "database" => "Supabase"]
        : ["status" => "error", "message" => $res['error'] ?? "Supabase connection failed"]);
    exit;
}

include_once __DIR__ . '/../class/DbTest.php';
$dbTest = new DbTest($db);
$response = $dbTest->checkConnection();

echo json_encode($response);
?>
