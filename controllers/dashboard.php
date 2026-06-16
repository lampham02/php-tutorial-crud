<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../users.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /login');
    exit;
}

$error      = '';
$errorModal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'editProfile') {
        $error = users_update_profile(
            $pdo,
            (int)$_SESSION['user_id'],
            trim($_POST['nameChange'] ?? ''),
            trim($_POST['usernameChange'] ?? ''),
            trim($_POST['emailChange'] ?? ''),
            $_POST['passwordChange'] ?? '',
            $_POST['confirmPasswordChange'] ?? ''
        ) ?? '';
        if ($error) {
            $errorModal = 'edit-modal';
        } else {
            header('Location: /dashboard');
            exit;
        }
    } elseif ($action === 'adminUpdate') {
        $targetId = (int)($_POST['target_id'] ?? 0);
        $error = users_admin_update(
            $pdo,
            (int)$_SESSION['user_id'],
            $targetId,
            trim($_POST['new_name'] ?? ''),
            trim($_POST['new_username'] ?? ''),
            trim($_POST['new_email'] ?? ''),
            $_POST['new_password'] ?? '',
            $_POST['confirm_password'] ?? '',
            isset($_POST['new_is_admin'])
        ) ?? '';
        if ($error) {
            $errorModal = 'admin-modal-' . $targetId;
        } else {
            header('Location: /dashboard');
            exit;
        }
    }
}

$user = users_get($pdo, (int)$_SESSION['user_id']);
if (!$user) {
    unset($_SESSION['user_id']);
    header('Location: /login');
    exit;
}

$allUsers = $user['is_admin'] ? users_get_all($pdo) : [];

require __DIR__ . '/../views/dashboard.php';
