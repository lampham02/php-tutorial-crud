<?php
session_start();
require_once 'db.php';
require_once 'users.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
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
            header('Location: dashboard.php');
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
            header('Location: dashboard.php');
            exit;
        }
    }
}

$user = users_get($pdo, (int)$_SESSION['user_id']);
if (!$user) {
    unset($_SESSION['user_id']);
    header('Location: index.php');
    exit;
}

$allUsers = $user['is_admin'] ? users_get_all($pdo) : [];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account</title>
    <link rel="stylesheet" href="css/dashboard.css">
</head>

<body>

    <!-- Top bar -->
    <div class="topbar">
        <div class="topbar-left">
            <span class="topbar-label">Account</span>
            <span class="topbar-title">
                <?= htmlspecialchars($user['name']) ?>
                <span>&middot; <?= htmlspecialchars($user['username']) ?></span>
            </span>
        </div>
        <div style="display:flex;gap:10px;">
            <button class="btn-edit" onclick="document.getElementById('edit-modal').showModal()">
                &#8593; Edit my account
            </button>
            <form method="POST" action="logout.php">
                <button type="submit" class="btn-logout">Logout</button>
            </form>
        </div>
    </div>

    <!-- Main content -->
    <div class="content">

        <?php if ($error): ?>
            <p class="error-msg"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <!-- Profile card -->
        <div class="profile-card">
            <div class="avatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></div>
            <div class="profile-info">
                <div class="profile-name"><?= htmlspecialchars($user['name']) ?></div>
                <div class="profile-username"><?= htmlspecialchars($user['username']) ?></div>
                <div class="info-table">
                    <span class="info-label">Email</span>
                    <span class="info-value"><?= htmlspecialchars($user['email']) ?></span>
                </div>
            </div>
        </div>

        <!-- Admin panel -->
        <?php if ($user['is_admin']): ?>
            <div class="admin-section">
                <h2>Admin panel</h2>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Admin</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($allUsers as $u): ?>
                            <tr>
                                <td><?= (int)$u['id'] ?></td>
                                <td><?= htmlspecialchars($u['name']) ?></td>
                                <td><?= htmlspecialchars($u['username']) ?></td>
                                <td><?= htmlspecialchars($u['email']) ?></td>
                                <td><?= $u['is_admin'] ? 'Yes' : 'No' ?></td>
                                <td>
                                    <button class="btn-save"
                                        onclick="document.getElementById('admin-modal-<?= (int)$u['id'] ?>').showModal()">
                                        Edit
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

    </div>

    <!-- Edit modal -->
    <dialog id="edit-modal">
        <div class="modal-header">
            <h2>Edit profile</h2>
            <button class="modal-close" onclick="document.getElementById('edit-modal').close()">&times;</button>
        </div>
        <form method="POST" action="dashboard.php" onsubmit="return checkPasswordMatch(this)">
            <input type="hidden" name="action" value="editProfile">
            <div class="modal-body">
                <div class="modal-row">
                    <label>Name</label>
                    <input type="text" name="nameChange" value="<?= htmlspecialchars($user['name']) ?>" required maxlength="255">
                </div>
                <div class="modal-row">
                    <label>Username</label>
                    <input type="text" name="usernameChange" value="<?= htmlspecialchars($user['username']) ?>" required maxlength="255">
                </div>
                <div class="modal-row">
                    <label>Email</label>
                    <input type="email" name="emailChange" value="<?= htmlspecialchars($user['email']) ?>" required maxlength="255">
                </div>
                <div class="modal-row">
                    <label>
                        New password
                        <div class="hint">Leave blank to keep current</div>
                    </label>
                    <input type="password" name="passwordChange" placeholder="New password" maxlength="255">
                </div>
                <div class="modal-row">
                    <label>Confirm password</label>
                    <input type="password" name="confirmPasswordChange" placeholder="Confirm new password" maxlength="255">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="document.getElementById('edit-modal').close()">Cancel</button>
                <button type="submit" class="btn-update">Update</button>
            </div>
        </form>
    </dialog>

    <!-- Admin edit modals -->
    <?php if ($user['is_admin']): foreach ($allUsers as $u): ?>
    <dialog id="admin-modal-<?= (int)$u['id'] ?>">
        <div class="modal-header">
            <h2>Edit user</h2>
            <button class="modal-close" onclick="this.closest('dialog').close()">&times;</button>
        </div>
        <form method="POST" action="dashboard.php" onsubmit="return checkPasswordMatch(this)">
            <input type="hidden" name="action" value="adminUpdate">
            <input type="hidden" name="target_id" value="<?= (int)$u['id'] ?>">
            <div class="modal-body">
                <div class="modal-row">
                    <label>Name</label>
                    <input type="text" name="new_name" value="<?= htmlspecialchars($u['name']) ?>" required maxlength="255">
                </div>
                <div class="modal-row">
                    <label>Username</label>
                    <input type="text" name="new_username" value="<?= htmlspecialchars($u['username']) ?>" required maxlength="255">
                </div>
                <div class="modal-row">
                    <label>Email</label>
                    <input type="email" name="new_email" value="<?= htmlspecialchars($u['email']) ?>" required maxlength="255">
                </div>
                <div class="modal-row">
                    <label>
                        New password
                        <div class="hint">Leave blank to keep current</div>
                    </label>
                    <input type="password" name="new_password" placeholder="New password" maxlength="255">
                </div>
                <div class="modal-row">
                    <label>Confirm password</label>
                    <input type="password" name="confirm_password" placeholder="Confirm new password" maxlength="255">
                </div>
                <div class="modal-row">
                    <label>Admin</label>
                    <input type="checkbox" name="new_is_admin" value="1"
                        <?= $u['is_admin'] ? 'checked' : '' ?>
                        <?= $u['id'] === $_SESSION['user_id'] ? 'disabled title="Cannot change your own admin status"' : '' ?>>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="this.closest('dialog').close()">Cancel</button>
                <button type="submit" class="btn-update">Update</button>
            </div>
        </form>
    </dialog>
    <?php endforeach; endif; ?>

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

        <?php if ($errorModal): ?>
            document.getElementById(<?= json_encode($errorModal) ?>).showModal();
        <?php endif; ?>
    </script>

</body>

</html>
