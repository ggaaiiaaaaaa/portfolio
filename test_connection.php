<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");

include_once 'api/database.php';
include_once 'class/DbTest.php';

$database = new Database();
$db = $database->getConnection();

$dbTest = new DbTest($db);
$response = $dbTest->checkConnection();

echo json_encode($response);
?>
