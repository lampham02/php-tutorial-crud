<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = auth_login($pdo, $_POST['identity'] ?? '', $_POST['password'] ?? '') ?? '';
    if (!$error) {
        header('Location: /dashboard');
        exit;
    }
}

require __DIR__ . '/../views/login.php';
