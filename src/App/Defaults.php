<?php

namespace App;

class Defaults
{
    public static string $appName = "evtracker";
    public static string $baseDir = "/var/www/html/evtracker";
    public static string $jwtCookieName = 'evtracker-auth-token';
    public static string $jwtKey = '0xDEADBEEF';
    public static string $adminUserGroup = 'ev.admin';

    public static function overrideBaseDir(string $newBaseDir): void
    {
        self::$baseDir = $newBaseDir;
    }
}
