<?php

require '../../vendor/autoload.php';

use App\Defaults as AppDefaults;
use JWT\JWT;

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

//ldap_set_option(NULL, LDAP_OPT_DEBUG_LEVEL, 7);

$user = "uid=".$data->username.", ou=people, dc=plague, dc=org";
$pass = $data->password;

$ldap = ldap_connect("ldap://ldap:3890") or die("Unable to connect to LDAP server.");
ldap_set_option($ldap, LDAP_OPT_PROTOCOL_VERSION, 3);

$bind = @ldap_bind($ldap, $user, $pass);

if (!$bind) {
    ldap_unbind($ldap);
    http_response_code(401);
    echo json_encode(["code" => 401, "message" => "Unauthorized"]);
   exit;
}

$groups = [];

/* get email/claims/roles/etc here and stick into the payload */
$rs = ldap_search($ldap, "dc=plague, dc=org", "uid=" . $data->username, array("dn", "mail", "memberOf"));

$entries = ldap_get_entries($ldap, $rs)[0]['memberof'];
$emails = ldap_get_entries($ldap, $rs)[0]['mail'];

for ($i = 0; $i < $entries['count']; $i++) {
    [$prefix, $group] = explode("=", substr($entries[$i], 0, strpos($entries[$i], ",")));

    if (preg_match('/^ev\..*$/', $group)) {
        $groups[] = $group;
    }
}

ldap_unbind($ldap);

if (!in_array(AppDefaults::$adminUserGroup, $groups)) {
    http_response_code(401);
    echo json_encode(["code" => 401, "message" => "Unauthorized"]);
    exit;
}

$jwt = new JWT(AppDefaults::$jwtKey);

$token = $jwt->encode([
    "iss" => AppDefaults::$appName,   // issuer
    "aud" => "auth", // audience
    "iat" => time(),          // issued at
    "nbf" => time(),          // not before
    "exp" => time() + 3600,   // expiration
    "user" => $data->username,
    "email" => $emails[0],
    "groups" => $groups
]);

if (isset($_COOKIE[AppDefaults::$jwtCookieName])) {
    setcookie(AppDefaults::$jwtCookieName, "", time() - 3600, httponly:true);
}

setcookie(AppDefaults::$jwtCookieName, $token, time() + 3600, "/", httponly:true);
//setcookie("plague-nba-auth-username", $data->username, time() + 3600, "/", httponly:true);

echo json_encode(["code" => 200, "message" => "Authorized", "cookie" => $token]);
//error_log(print_r($_SERVER['HTTP_COOKIE']), 3, AppDefaults::$baseDir . "/phperr.log");
exit();

?>
