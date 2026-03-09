<?php

namespace JWT;

use App\Defaults as AppDefaults;
use JWT\JWT;

class Authenticate
{
    protected string $username = '';
    protected string $email = '';
    protected $groups = [];

    public function __construct(private JWT $jwt) {
    }

    public function validateJWT(): bool {
        if (isset($_COOKIE[AppDefaults::$jwtCookieName])) {
            $token = $_COOKIE[AppDefaults::$jwtCookieName];
            $payload = [];

            try {
                $payload = $this->jwt->decode($token);
            } catch (Exception $e) {
                return false;
            }

            $this->username = $payload['user'] ?? '';
            $this->email = $payload['email'] ?? '';
            $this->groups = $payload['groups'];            

            return true;
        }

        return false;
    }

    public function getUsername(): string {
        return $this->username;
    }

    public function getEmail(): string {
        return $this->email;
    }

    public function isPlayer(): bool {
        if (in_array(AppDefaults::$appPlayerGroup, $this-groups)) {
            return true;
        }

        return false;
    }

    public function isAdmin(): bool {
        if (in_array(AppDefaults::$appAdminGroup, $this->groups)) {
            return true;
        }

        return false;
    }
}
