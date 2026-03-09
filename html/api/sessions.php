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

$pdb = new \PDO('sqlite:' . AppDefaults::$baseDir . '/data/app.db');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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

    /* Purge deleted rows from the database */
    $rowsIds = [];

    foreach ($data as $row) {
        if (isset($row->id)) {
            $rowIds[] = $row->id;
        }
    }

    $q = "DELETE FROM sessions WHERE rowid NOT IN (" . implode(',', array_fill(0, count($rowIds), '?')) . ")";
    $stmt = $pdb->prepare($q);
    $stmt->execute($rowIds);

    /* Now we can update or add anything that's dirty */
    $q = <<< EOQ

    INSERT INTO sessions (id, vehicleid, starttime, stoptime, startbat, stopbat, mileage, chargeloc, chargetype)
    VALUES(:id, :vehicleid, :starttime, :stoptime, :startbat, :stopbat, :mileage, :chargeloc, :chargetype)

    ON CONFLICT(id) DO UPDATE SET
        starttime = excluded.starttime,
        stoptime = excluded.stoptime,
        startbat = excluded.startbat,
        stopbat = excluded.stopbat,
        mileage = excluded.mileage,
        chargeloc = excluded.chargeloc,
        chargetype = excluded.chargetype

    EOQ;

    $stmt = $pdb->prepare($q);

    foreach ($data as $row) {
        if ($row->Dirty === 'Yes') {

            $params = [
                ':id' => $row->id ?: null,
                ':vehicleid' => intval($row->vehicleId),
                ':starttime' => $row->startDateTime,
                ':stoptime' => $row->endDateTime,
                ':startbat' => floatval($row->startPercent / 100),
                ':stopbat' => floatval($row->stopPercent / 100),
                ':mileage' => intval($row->mileage),
                ':chargeloc' => $row->location,
                ':chargetype' => $row->type
            ];

            $stmt->bindValue(':id', $params[':id'], PDO::PARAM_INT);
            $stmt->bindValue(':vehicleid', $params[':vehicleid'], PDO::PARAM_INT);
            $stmt->bindValue(':starttime', $params[':starttime'], PDO::PARAM_STR);
            $stmt->bindValue(':stoptime', $params[':stoptime'], PDO::PARAM_STR);
            $stmt->bindValue(':startbat', $params[':startbat'], PDO::PARAM_STR);
            $stmt->bindValue(':stopbat', $params[':stopbat'], PDO::PARAM_STR);
            $stmt->bindValue(':mileage', $params[':mileage'], PDO::PARAM_STR);
            $stmt->bindValue(':chargeloc', $params[':chargeloc'], PDO::PARAM_STR);
            $stmt->bindValue(':chargetype', $params[':chargetype'], PDO::PARAM_STR);
            $stmt->execute();
        }
    }

    echo json_encode(["code" => 100, "message" => "Table update successful"]);

    exit();
} else if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!isset($_GET['vehicleid'])) {
        http_response_code(400);
        exit();
    }

    $q = <<< EOQ
        SELECT
        
        sessions.id
        , sessions.vehicleid
        , vehicle.make
        , vehicle.model
        , vehicle.batcap
        , vehicle.usablebatcap
        , sessions.starttime
        , sessions.stoptime
        , sessions.startbat
        , sessions.stopbat
        , lag(sessions.stopbat, 1, sessions.stopbat) over(order by sessions.starttime) as lastbat
        , lag(sessions.mileage, 1, sessions.mileage) over(order by sessions.starttime) as startmileage
        , sessions.mileage
        , sessions.chargeloc
        , sessions.chargetype
        , settings.costkwh
        , settings.chargeloss

        FROM sessions

        LEFT JOIN (
            SELECT

            vehicleid
            , user
            , make
            , model
            , batcap
            , usablebatcap
            , startmileage
            , enabled
            , isdefault

            FROM vehicles
        ) vehicle ON sessions.vehicleid = vehicle.vehicleid

        LEFT JOIN (
            SELECT
            
            user
            , costkwh
            , chargeloss

            FROM settings
        ) settings ON vehicle.user = settings.user

        WHERE vehicle.user = :user
        AND sessions.vehicleid = :vehicleid
        AND vehicle.enabled = 1

        ORDER BY sessions.starttime ASC
    EOQ;

    $stmt = $pdb->prepare($q);
    $stmt->bindValue(':user', $auth->getUsername(), PDO::PARAM_STR);
    $stmt->bindValue(':vehicleid', intval($_GET['vehicleid']), PDO::PARAM_INT);
    $stmt->execute();
    $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    http_response_code(200);
    echo json_encode($sessions);
}
?>
