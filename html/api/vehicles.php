<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Defaults as AppDefaults;
use JWT\JWT;
use JWT\Authenticate;

$auth = new Authenticate(new JWT(AppDefaults::$jwtKey));

if (!$auth->validateJWT()) {
    http_response_code(401);
    exit();
}

$pdb = new \PDO('sqlite:' . AppDefaults::$baseDir . '/data/app.db');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contentType = isset($_SERVER["CONTENT_TYPE"]) ? trim($_SERVER["CONTENT_TYPE"]) : '';

    if ($contentType !== 'application/json') {
        http_response_code(415);
        exit();
    }

    $input = fopen('php://input', 'r');
    stream_filter_append($input, 'convert.iconv.UTF-8/UTF-8');
    $data = json_decode(stream_get_contents($input));
    fclose($input);

    $keepIds = [];

    foreach ($data as $row) {
        if ($row->VehicleID !== '') {
            $keepIds[] = $row->VehicleID;
        }
    }

    /* Remove any deleted records */
    $q = "DELETE FROM vehicles WHERE user = :user AND vehicleid NOT IN (" . implode(',', array_fill(0, count($keepIds), '?')) . ")";
    $stmt = $pdb->prepare($q);
    $stmt->execute(array_merge([$auth->getUsername()], $keepIds));

    /* Now we're going to update existing or add new vehicles */
    $q= <<<EOQ

    INSERT INTO vehicles (vehicleid, user, year, make, model, batcap, usablebatcap, startmileage, enabled, isdefault)
    VALUES (:vehicleid, :user, :year, :make, :model, :batcap, :usablebatcap, :startmileage, :enabled, :isdefault)

    ON CONFLICT(vehicleid) DO UPDATE SET
        year = excluded.year,
        make = excluded.make,
        model = excluded.model,
        batcap = excluded.batcap,
        usablebatcap = excluded.usablebatcap,
        startmileage = excluded.startmileage,
        enabled = excluded.enabled,
        isdefault = excluded.isdefault

    EOQ;

    foreach ($data as $row) {
        if ($row->Dirty !== 'Yes') {
            continue;
        }

        $stmt = $pdb->prepare($q);
        $stmt->execute([
            ':vehicleid' => $row->VehicleID ?: null,
            ':user' => $auth->getUsername(),
            ':year' => intval($row->year),
            ':make' => $row->make,
            ':model' => $row->model,
            ':batcap' => floatval($row->batteryCapacity),
            ':usablebatcap' => floatval($row->usableBattery),
            ':startmileage' => intval($row->startMileage),
            ':enabled' => $row->enabled === 'Yes' ? intval(1) : intval(0),
            ':isdefault' => $row->isDefault === 'Yes' ? intval(1) : intval(0)
        ]);
    }
    http_response_code(200);

    exit();
} else if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $q = "SELECT vehicleid, year, make, model, enabled, isdefault FROM vehicles WHERE user = :user";
    $stmt = $pdb->prepare($q);
    $stmt->execute([':user' => $auth->getUsername()]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    http_response_code(200);
    echo json_encode($results);
}

?>