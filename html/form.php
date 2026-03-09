<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Defaults as AppDefaults;
use JWT\JWT;
use JWT\Authenticate;

$auth = new Authenticate(new JWT(AppDefaults::$jwtKey));

if (!$auth->validateJWT()) {
    header('Location: login.php');
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EV Tracker Form</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #212529;
            color: #e9ecef;
        }
        .form-container {
            max-width: 600px;
            margin: 40px auto;
            padding: 30px;
            background-color: #343a40;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.3);
        }
        .form-control, .form-select {
            background-color: #495057;
            color: #e9ecef;
            border-color: #6c757d;
        }
        .form-control:focus, .form-select:focus {
            background-color: #495057;
            color: #e9ecef;
            border-color: #80bdff;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }
        .form-label {
            color: #e9ecef;
            font-weight: 500;
        }
        .btn-primary {
            background-color: #007bff;
            border-color: #007bff;
        }
        .btn-primary:hover {
            background-color: #0056b3;
            border-color: #0056b3;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-md navbar-dark bg-dark mb-4">
        <div class="container-fluid"> <a class="navbar-brand" href="#">EV Tracker</a> <button class="navbar-toggler"
                type="button" data-bs-toggle="collapse" data-bs-target="#navbarCollapse" aria-controls="navbarCollapse"
                aria-expanded="false" aria-label="Toggle navigation"> <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarCollapse">
                <ul class="navbar-nav me-auto mb-2 mb-md-0">
                    <li class="nav-item"> <a class="nav-link active" aria-current="page" href="#">Home</a> </li>
                    <li class="nav-item"> <a class="nav-link" href="#">New Entry</a> </li>
                    <li class="nav-item"> <a class="nav-link" href="#">View Data</a> </li>
                </ul>
                <ul class="navbar-nav d-flex align-items-right">
                    <li class="nav-item"> <a class="nav-link" href="#">Logout</a> </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="form-container">
        <h1 class="mb-4 text-center">EV Tracker</h1>
        <form id="evForm">
            <div class="mb-3">
                <label for="startDateTime" class="form-label">Start Date/Time</label>
                <input type="datetime-local" class="form-control" id="startDateTime" name="startDateTime" required>
            </div>

            <div class="mb-3">
                <label for="endDateTime" class="form-label">End Date/Time</label>
                <input type="datetime-local" class="form-control" id="stopDateTime" name="stopDateTime" required>
            </div>

            <div class="mb-3">
                <label for="startPercent" class="form-label">Start %</label>
                <input type="text" class="form-control" id="startPercent" name="startPercent" placeholder="Enter start percentage" required>
            </div>

            <div class="mb-3">
                <label for="stopPercent" class="form-label">Stop %</label>
                <input type="text" class="form-control" id="stopPercent" name="stopPercent" placeholder="Enter stop percentage" required>
            </div>

            <div class="mb-3">
                <label for="mileage" class="form-label">Mileage</label>
                <input type="text" class="form-control" id="mileage" name="mileage" placeholder="Enter mileage" required>
            </div>

            <div class="mb-3">
                <label for="location" class="form-label">Location</label>
                <select class="form-select" id="location" name="location" required>
                    <option value="">Select a location</option>
                    <option value="Home">Home</option>
                    <option value="Public">Public</option>
                </select>
            </div>

            <div class="mb-3">
                <label for="type" class="form-label">Type</label>
                <select class="form-select" id="type" name="type" required>
                    <option value="">Select a type</option>
                    <option value="Level 1">Level 1</option>
                    <option value="Level 2">Level 2</option>
                    <option value="DCFC">DCFC</option>
                    <option value="DFSFC">DFSFC</option>
                </select>
            </div>

            <button type="button" class="btn btn-primary w-100 mt-4" onclick="insert();">Submit</button>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script type="text/javascript">
        function insert() {
            var xhr = new XMLHttpRequest();

            xhr.onload = function () {
                console.log(this.responseText);
                var msg = JSON.parse(this.responseText);

                if (msg.code == 401) {
                    console.log('Unauthorized - Redirecting');
                    window.location.href = 'logout.php';
                } else {
                    ;
                }
            }

            const params = {
                startdate: document.querySelector('#startDateTime').value,
                stopdate: document.querySelector('#stopDateTime').value,
                startbat: document.querySelector('#startPercent').value,
                stopbat: document.querySelector('#stopPercent').value,
                mileage: document.querySelector('#mileage').value,
                chargeloc: document.querySelector('#location').value,
                chargetype: document.querySelector('#type').value
            }

            xhr.open('POST', '/api/insert.php');
            xhr.setRequestHeader('Content-type', 'application/json');
            xhr.send(JSON.stringify(params));
        }
    </script>
</body>
</html>