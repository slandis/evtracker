<?php

require '../../vendor/autoload.php';

use App\Defaults as AppDefaults;
use JWT\Authenticate;
use JWT\JWT as JWT;

$auth = new Authenticate(new JWT(AppDefaults::$jwtKey));

if ($auth->validateJWT()) {
    setcookie(AppDefaults::$jwtCookieName, "", 1, "/", httponly:true);
}

header('Location: /login.php');
exit;

?>