<?php
session_start();
require 'db.php';

$error = '';

// no user id - back to login
if (!$_SESSION['user_id']) {
    header('Location: index.php');
    exit;
}

// handling POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'changeName') {
        $nameChange = trim($_POST['nameChange'] ?? '');

        if ($nameChange === '') {
            $error = "Name cannot be empty";
        } elseif (strlen($nameChange) > 255) {
            $error = "Name is too long (max 255 characters)";
        } else {
            $stmt = $pdo->prepare('UPDATE users SET name = :nameChange WHERE id = :id');
            $res = $stmt->execute([':nameChange' => $nameChange, ':id' => $_SESSION["user_id"]]);
            if (!$res) {
                $error = "Error setting new name";
            }
        }
    } elseif ($action === 'changeEmail') {
        $emailChange = trim($_POST['emailChange'] ?? '');

        if ($emailChange === '') {
            $error = "Email cannot be empty";
        } elseif (strlen($emailChange) > 255) {
            $error = "Email is too long (max 255 characters)";
        } elseif (!filter_var($emailChange, FILTER_VALIDATE_EMAIL)) {
            $error = "Invalid email address";
        } else {
            $stmt = $pdo->prepare('UPDATE users SET email = :emailChange WHERE id = :id');
            $res = $stmt->execute([':emailChange' => $emailChange, ':id' => $_SESSION["user_id"]]);
            if (!$res) {
                $error = "Error setting new email";
            }
        }
    } elseif ($action === 'changeUsername') {
        $usernameChange = trim($_POST['usernameChange'] ?? '');

        if ($usernameChange === '') {
            $error = "Username cannot be empty";
        } elseif (strlen($usernameChange) > 255) {
            $error = "Username is too long (max 255 characters)";
        } else {
            $stmt = $pdo->prepare('UPDATE users SET username = :usernameChange WHERE id = :id');
            $res = $stmt->execute([':usernameChange' => $usernameChange, ':id' => $_SESSION["user_id"]]);
            if (!$res) {
                $error = "Error setting new username";
            }
        }
    } elseif ($action === 'changePassword') {
        $passwordChange = $_POST['passwordChange'] ?? '';
        $confirmPasswordChange = $_POST['confirmPasswordChange'] ?? '';

        if ($passwordChange === '') {
            $error = "Password cannot be empty";
        } elseif (strlen($passwordChange) > 255) {
            $error = "Password is too long (max 255 characters)";
        } elseif ($passwordChange !== $confirmPasswordChange) {
            $error = "Passwords do not match";
        } else {
            $passwordHash = password_hash($passwordChange, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('UPDATE users SET password = :passwordHash WHERE id = :id');
            $res = $stmt->execute([':passwordHash' => $passwordHash, ':id' => $_SESSION["user_id"]]);
            if (!$res) {
                $error = "Error setting new password";
            }
        }
    } elseif ($action === 'adminUpdate') {
        $checkStmt = $pdo->prepare('SELECT is_admin FROM users WHERE id = :id');
        $checkStmt->execute([':id' => $_SESSION['user_id']]);
        $checkUser = $checkStmt->fetch();

        if (!$checkUser || !$checkUser['is_admin']) {
            $error = "Unauthorized";
        } else {
            $targetId = (int)($_POST['target_id'] ?? 0);
            $newUsername = trim($_POST['new_username'] ?? '');
            $newEmail = trim($_POST['new_email'] ?? '');
            $newName = trim($_POST['new_name'] ?? '');
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';

            if ($targetId <= 0) {
                $error = "Invalid user ID";
            } elseif ($newUsername === '') {
                $error = "Username cannot be empty";
            } elseif (strlen($newUsername) > 255) {
                $error = "Username is too long (max 255 characters)";
            } elseif ($newEmail === '') {
                $error = "Email cannot be empty";
            } elseif (strlen($newEmail) > 255) {
                $error = "Email is too long (max 255 characters)";
            } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
                $error = "Invalid email address";
            } elseif ($newName === '') {
                $error = "Name cannot be empty";
            } elseif (strlen($newName) > 255) {
                $error = "Name is too long (max 255 characters)";
            } elseif ($newPassword !== '' && strlen($newPassword) > 255) {
                $error = "Password is too long (max 255 characters)";
            } elseif ($newPassword !== '' && $newPassword !== $confirmPassword) {
                $error = "Passwords do not match";
            } else {
                $stmt = $pdo->prepare('UPDATE users SET username = :username, email = :email, name = :name WHERE id = :id');
                $res = $stmt->execute([':username' => $newUsername, ':email' => $newEmail, ':name' => $newName, ':id' => $targetId]);
                if (!$res) {
                    $error = "Error updating user";
                }

                if ($newPassword !== '') {
                    $hash = password_hash($newPassword, PASSWORD_DEFAULT);
                    $stmt2 = $pdo->prepare('UPDATE users SET password = :hash WHERE id = :id');
                    $stmt2->execute([':hash' => $hash, ':id' => $targetId]);
                }
            }
        }
    }
}

// fetch personal data
try {
    $stmt = $pdo->prepare('SELECT name, is_admin FROM users WHERE id = :id');
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        unset($_SESSION['user_id']);
        header('Location: index.php');
        exit;
    }
} catch (PDOException $e) {
    $error = "Error: " . $e->getMessage();
}

// fetch admin data
$allUsers = [];
if ($user['is_admin']) {
    try {
        $stmt = $pdo->query('SELECT id, username, email, name FROM users ORDER BY id');
        $allUsers = $stmt->fetchAll();
    } catch (PDOException $e) {
        $error = "Error fetching users: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your account</title>
</head>

<body>

    <?php if ($error): ?>
        <p style="color:red"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <h1>Hello <?= htmlspecialchars($user['name']) ?></h1>

    <h2>Change personal details</h2>
    <form method="POST" action="dashboard.php">
        <input type="hidden" name="action" value="changeName">
        <input type="text" name="nameChange" placeholder="New name..." required maxlength="255">
        <button type="submit">Change name</button>
    </form>

    <form method="POST" action="dashboard.php">
        <input type="hidden" name="action" value="changeEmail">
        <input type="email" name="emailChange" placeholder="New email..." required maxlength="255">
        <button type="submit">Change email</button>
    </form>

    <form method="POST" action="dashboard.php">
        <input type="hidden" name="action" value="changeUsername">
        <input type="text" name="usernameChange" placeholder="New username..." required maxlength="255">
        <button type="submit">Change username</button>
    </form>

    <form method="POST" action="dashboard.php" onsubmit="return checkPasswordMatch(this)">
        <input type="hidden" name="action" value="changePassword">
        <input type="password" name="passwordChange" placeholder="New password..." required maxlength="255">
        <input type="password" name="confirmPasswordChange" placeholder="Confirm password..." required maxlength="255">
        <button type="submit">Change password</button>
    </form>

    <form method="POST" action="logout.php">
        <button type="submit">Logout</button>
    </form>

    <?php if ($user['is_admin']): ?>
        <h2>Admin panel</h2>
        <table border="1" cellpadding="6" cellspacing="0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Name</th>
                    <th>New password</th>
                    <th>Confirm password</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($allUsers as $u): ?>
                <tr>
                    <form method="POST" action="dashboard.php" onsubmit="return checkPasswordMatch(this)">
                        <input type="hidden" name="action" value="adminUpdate">
                        <input type="hidden" name="target_id" value="<?= (int)$u['id'] ?>">
                        <td><?= (int)$u['id'] ?></td>
                        <td><input type="text" name="new_username" value="<?= htmlspecialchars($u['username']) ?>" required maxlength="255"></td>
                        <td><input type="email" name="new_email" value="<?= htmlspecialchars($u['email']) ?>" required maxlength="255"></td>
                        <td><input type="text" name="new_name" value="<?= htmlspecialchars($u['name']) ?>" required maxlength="255"></td>
                        <td><input type="password" name="new_password" placeholder="Leave blank to keep" maxlength="255"></td>
                        <td><input type="password" name="confirm_password" placeholder="Confirm new password" maxlength="255"></td>
                        <td><button type="submit">Save</button></td>
                    </form>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <script>
        function checkPasswordMatch(form) {
            const pw = form.querySelector('[name="passwordChange"], [name="new_password"]');
            const confirm = form.querySelector('[name="confirmPasswordChange"], [name="confirm_password"]');
            if (pw && confirm && pw.value !== '' && pw.value !== confirm.value) {
                alert('Passwords do not match');
                return false;
            }
            return true;
        }
    </script>

</body>

</html>
