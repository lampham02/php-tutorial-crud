<?php
session_start();
require_once 'db.php';
require_once 'auth.php';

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
        header('Location: dashboard.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register</title>
    <link rel="stylesheet" href="css/login.css">
</head>

<body>

    <!-- Left panel -->
    <div class="auth-panel">
        <h1>Create account</h1>
        <p class="subtitle">Fill in the details below to get started.</p>
        <hr class="divider">

        <?php if ($error): ?>
            <p class="error-msg"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="POST" action="register.php">
            <div class="form-group">
                <label>Name</label>
                <input type="text" name="name" placeholder="Your full name" value="<?= htmlspecialchars($post['name'] ?? '') ?>" required maxlength="255">
            </div>
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" placeholder="Your username" value="<?= htmlspecialchars($post['username'] ?? '') ?>" required maxlength="255">
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" placeholder="Your email" value="<?= htmlspecialchars($post['email'] ?? '') ?>" required maxlength="255">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="At least 8 characters" required minlength="8" maxlength="255">
            </div>
            <button type="submit" class="btn-primary">Register</button>
        </form>

        <p style="margin-top:16px;font-size:13px;">Already have an account? <a href="index.php" style="color:#2563eb;text-decoration:none;">Sign in</a></p>
    </div>

    <!-- Right panel -->
    <div class="hero-panel"></div>

</body>

</html>
