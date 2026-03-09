<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Defaults as AppDefaults;
use JWT\JWT;
use JWT\Authenticate;

$auth = new Authenticate(new JWT(AppDefaults::$jwtKey));

if ($auth->validateJWT()) {
    header('Location: index.php');
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EV Tracker - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #212529;
            color: #e9ecef;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .login-container {
            max-width: 400px;
            width: 100%;
            padding: 30px;
            background-color: #343a40;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.3);
        }
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .login-header h1 {
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 10px;
        }
        .login-header p {
            color: #adb5bd;
            font-size: 14px;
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
            font-size: 14px;
        }
        .form-check-label {
            color: #adb5bd;
            font-size: 14px;
        }
        .form-check-input {
            background-color: #495057;
            border-color: #6c757d;
        }
        .form-check-input:checked {
            background-color: #007bff;
            border-color: #007bff;
        }
        .btn-primary {
            background-color: #007bff;
            border-color: #007bff;
            font-weight: 500;
            padding: 10px;
            font-size: 16px;
        }
        .btn-primary:hover {
            background-color: #0056b3;
            border-color: #0056b3;
        }
        .login-footer {
            text-align: center;
            margin-top: 20px;
        }
        .login-footer a {
            color: #80bdff;
            text-decoration: none;
            font-size: 14px;
        }
        .login-footer a:hover {
            color: #b3d9ff;
            text-decoration: underline;
        }
        .login-footer p {
            color: #adb5bd;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1>EV Tracker</h1>
            <p>Sign in to your account</p>
        </div>

        <form>
            <div class="mb-3">
                <label for="username" class="form-label">Username</label>
                <input type="username" class="form-control" id="username" name="username" placeholder="Enter your username" required>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" class="form-control" id="password" name="password" placeholder="Enter your password" required>
            </div>

            <button type="button" class="btn btn-primary w-100" onclick="login();">Sign In</button>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script type="text/javascript">
        function login() {
            var xhr = new XMLHttpRequest();

            xhr.onload = function () {
                console.log(this.responseText);
                var msg = JSON.parse(this.responseText);

                if (msg.code == 200) {
                  console.log('Authorized - Redirecting');
                    window.location.href = 'index.php';
                } else {
                    ;
                }
            }

            const params = {
                username: document.querySelector('#username').value,
                password: document.querySelector('#password').value
            }

            xhr.open('POST', '/api/login.php');
            xhr.setRequestHeader('Content-type', 'application/json');
            xhr.send(JSON.stringify(params));
        }
    </script>
</body>
</html>