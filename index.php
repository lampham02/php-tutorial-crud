<?php
session_start();

$path = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/') ?: '/';

match ($path) {
    '/', '/login'  => require __DIR__ . '/controllers/login.php',
    '/register'    => require __DIR__ . '/controllers/register.php',
    '/dashboard'   => require __DIR__ . '/controllers/dashboard.php',
    '/logout'      => require __DIR__ . '/controllers/logout.php',
    default        => (function () {
        http_response_code(404);
        echo '404 Not Found';
    })(),
};
