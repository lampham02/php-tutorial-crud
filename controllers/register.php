<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';

$error = '';
$post  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post = [
        'name'     => trim($_POST['name'] ?? ''),
        'username' => trim($_POST['username'] ?? ''),
        'email'    => trim($_POST['email'] ?? ''),
        'password' => $_POST['password'] ?? '',
    ];
    $error = auth_register($pdo, $post['name'], $post['username'], $post['email'], $post['password']) ?? '';
    if (!$error) {
        header('Location: /dashboard');
        exit;
    }
}

require __DIR__ . '/../views/register.php';
