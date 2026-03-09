<?php

namespace App;

use App\Defaults as AppDefaults;

class Query {
    function getChargeStats(): array
    {
        $pdb = new \PDO('sqlite:' . AppDefaults::$baseDir . '/data/app.db');

        $q = "SELECT startdate, enddate, startbat, endbat, chargeloc, chargetype FROM charges";
    }
}