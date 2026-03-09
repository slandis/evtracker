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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('ALLOW: POST');
    exit();
}

$contentType = isset($_SERVER["CONTENT_TYPE"]) ? trim($_SERVER["CONTENT_TYPE"]) : '';

if ($contentType !== 'application/json') {
    http_response_code(415);
    echo json_encode(["code" => 415, "message" => "Only JSON content is supported"]);
    exit();
}

$input = fopen('php://input', 'r');
stream_filter_append($input, 'convert.iconv.UTF-8/UTF-8');
$data = json_decode(stream_get_contents($input));
fclose($input);

$pdb = new \PDO('sqlite:' . AppDefaults::$baseDir . '/data/app.db');

// Update or insert global settings
$q = <<<EOQ
INSERT INTO settings (user, chargelevel, costkwh, chargeloss)
VALUES (:user, :chargelevel, :costkwh, :chargeloss)
ON CONFLICT(user) DO UPDATE SET
    chargelevel = excluded.chargelevel,
    costkwh = excluded.costkwh,
    chargeloss = excluded.chargeloss
EOQ;

$stmt = $pdb->prepare($q);
$stmt->execute([
    ':user' => $auth->getUsername(),
    ':chargelevel' => $data->homeChargingLevel,
    ':costkwh' => $data->homeCostPerKwh,
    ':chargeloss' => $data->homeChargingLoss / 100 /* convert to decimal for storage */
]);

echo json_encode(["code" => 100, "message" => "Settings update successful"]);
exit();

?>
