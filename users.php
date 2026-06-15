<?php
require_once __DIR__ . '/db.php';

function users_get(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT id, name, username, email, is_admin FROM users WHERE id = :id');
    $stmt->execute([':id' => $id]);
    return $stmt->fetch() ?: null;
}

function users_get_all(PDO $pdo): array
{
    return $pdo->query('SELECT id, username, email, name, is_admin FROM users ORDER BY id')->fetchAll();
}

function users_update_profile(PDO $pdo, int $userId, string $name, string $username, string $email, string $password, string $confirmPassword): ?string
{
    if ($name === '')     return 'Name cannot be empty.';
    if ($username === '') return 'Username cannot be empty.';
    if ($email === '')    return 'Email cannot be empty.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return 'Invalid email address.';
    if ($password !== '' && $password !== $confirmPassword) return 'Passwords do not match.';
    if ($password !== '' && strlen($password) < 8) return 'Password must be at least 8 characters.';

    try {
        $stmt = $pdo->prepare('UPDATE users SET name = :name, username = :username, email = :email WHERE id = :id');
        $stmt->execute([':name' => $name, ':username' => $username, ':email' => $email, ':id' => $userId]);
    } catch (PDOException $e) {
        return 'Username or email already taken.';
    }

    if ($password !== '') {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE users SET password = :hash WHERE id = :id');
        $stmt->execute([':hash' => $hash, ':id' => $userId]);
    }

    return null;
}

function users_admin_update(PDO $pdo, int $currentUserId, int $targetId, string $name, string $username, string $email, string $password, string $confirmPassword, bool $isAdmin): ?string
{
    $stmt = $pdo->prepare('SELECT is_admin FROM users WHERE id = :id');
    $stmt->execute([':id' => $currentUserId]);
    $caller = $stmt->fetch();
    if (!$caller || !$caller['is_admin']) return 'Unauthorized.';

    if ($targetId <= 0)          return 'Invalid user ID.';
    if ($name === '')            return 'Name cannot be empty.';
    if (strlen($name) > 255)    return 'Name is too long (max 255 characters).';
    if ($username === '')        return 'Username cannot be empty.';
    if (strlen($username) > 255) return 'Username is too long (max 255 characters).';
    if ($email === '')           return 'Email cannot be empty.';
    if (strlen($email) > 255)   return 'Email is too long (max 255 characters).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return 'Invalid email address.';
    if ($password !== '' && strlen($password) > 255) return 'Password is too long (max 255 characters).';
    if ($password !== '' && $password !== $confirmPassword) return 'Passwords do not match.';
    if ($targetId === $currentUserId && $isAdmin !== (bool)$caller['is_admin']) {
        return 'You cannot change your own admin status.';
    }

    try {
        $stmt = $pdo->prepare('UPDATE users SET name = :name, username = :username, email = :email, is_admin = :is_admin WHERE id = :id');
        $stmt->execute([':name' => $name, ':username' => $username, ':email' => $email, ':is_admin' => $isAdmin ? 1 : 0, ':id' => $targetId]);
    } catch (PDOException $e) {
        return 'Username or email already taken.';
    }

    if ($password !== '') {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE users SET password = :hash WHERE id = :id');
        $stmt->execute([':hash' => $hash, ':id' => $targetId]);
    }

    return null;
}
