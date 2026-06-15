<?php
require_once __DIR__ . '/db.php';

function auth_login(PDO $pdo, string $identity, string $password): ?string
{
    if ($identity === '' || $password === '') {
        return 'All fields are required.';
    }

    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = :iden OR email = :iden');
    $stmt->execute([':iden' => $identity]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        return 'Invalid username/email or password.';
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    return null;
}

function auth_register(PDO $pdo, string $name, string $username, string $email, string $password): ?string
{
    if (!$name || !$username || !$email || !$password) {
        return 'All fields are required.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Invalid email address.';
    }
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters.';
    }

    $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
    $stmt->execute([$username, $email]);
    if ($stmt->fetch()) {
        return 'Username or email already taken.';
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (name, username, email, password) VALUES (?, ?, ?, ?)');
    $stmt->execute([$name, $username, $email, $hash]);

    session_regenerate_id(true);
    $_SESSION['user_id'] = $pdo->lastInsertId();
    return null;
}

function auth_logout(): void
{
    session_destroy();
}
