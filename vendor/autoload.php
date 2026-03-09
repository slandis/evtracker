<?php

spl_autoload_register(function ($class) {
    $dirs = [
        '/var/www/html/ev/src/',
        '/home/slandis/nginx/sites/ev/src/'
    ];

    foreach ($dirs as $dir) {
        $relative_class = ltrim($class, '\\');
        $file = $dir . str_replace('\\', '/', $relative_class) . '.php';

        if (file_exists($file)) {
            require $file;
        }
    }
});

?>