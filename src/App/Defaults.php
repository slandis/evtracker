<?php

namespace App;

class Defaults
{
    public static string $appName = "plague-ev";
    public static string $baseDir = "/var/www/html/ev";
    public static string $jwtCookieName = 'plague-ev-auth-token';
    public static string $jwtKey = '480fac353b6a9579ff38ece98be99c8ea8ac3bc12f764b15e77b69aa1105cd7d';
    public static string $adminUserGroup = 'ev.admin';

    public static function overrideBaseDir(string $newBaseDir): void
    {
        self::$baseDir = $newBaseDir;
    }
}