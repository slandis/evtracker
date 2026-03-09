<?php

namespace App;

use App\Defaults as AppDefaults;

class Insert {
    function insertEntry($startdate, $enddate, $startbat, $endbat, $mileage, $chargeloc, $chargetype): bool
    {
        $pdb = new \PDO('sqlite:' . AppDefaults::$baseDir . '/data/app.db');

        $q = "INSERT INTO charges (startdate, enddate, startbat, endbat, mileage, chargeloc, chargetype) VALUES (:startdate, :enddate, :startbat, :endbat, :mileage, :chargeloc, :chargetype)";
       
        $stmt = $pdb->prepare($q);

        return $stmt->execute([
            ':startdate' => $startdate,
            ':enddate' => $enddate,
            ':startbat' => $startbat,
            ':endbat' => $endbat,
            ':mileage' => $mileage,
            ':chargeloc' => $chargeloc,
            ':chargetype' => $chargetype
        ]);
    }
}
?>