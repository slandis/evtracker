<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Defaults as AppDefaults;
use JWT\JWT;
use JWT\Authenticate;

$auth = new Authenticate(new JWT(AppDefaults::$jwtKey));

if (!$auth->validateJWT()) {
    http_response_code(401);
    echo json_encode(["code" => 401, "message" => "Unauthorized"]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('ALLOW: GET');
    exit();
}

$contentType = isset($_SERVER["CONTENT_TYPE"]) ? trim($_SERVER["CONTENT_TYPE"]) : '';

if ($contentType !== 'application/json') {
    http_response_code(415);
    echo json_encode(["code" => 415, "message" => "Only JSON content is supported"]);
    exit();
}

if (!isset($_GET['vehicleid'])) {
    http_response_code(400);
    echo json_encode(["code" => 400, "message" => "Missing vehicleid parameter"]);
    exit();
}

$vehicleId = $_GET['vehicleid'];

$pdb = new PDO('sqlite:' . __DIR__ . '/../../data/ev.db');
$q = "SELECT * FROM settings WHERE user = :user";
$stmt = $pdb->prepare($q);
$stmt->execute([':user' => $auth->getUsername()]);
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

$q = "SELECT * FROM vehicles WHERE user = :user and vehicleid = :vehicleid";
$stmt = $pdb->prepare($q);
$stmt->execute([':user' => $auth->getUsername(), ':vehicleid' => $vehicleId]);
$vehicle = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$vehicle) {
    http_response_code(404);
    echo json_encode(["code" => 404, "message" => "Vehicle not found"]);
    exit();
}

$q = "SELECT * FROM sessions WHERE user = :user and vehicleid = :vehicleid ORDER BY starttime DESC";
$stmt = $pdb->prepare($q);
$stmt->execute([':user' => $auth->getUsername(), ':vehicleid' => $vehicleId]);
$sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
