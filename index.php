<?php
session_start();
require_once 'db.php';
require_once 'auth.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = auth_login($pdo, $_POST['identity'] ?? '', $_POST['password'] ?? '') ?? '';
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
    <title>Sign in</title>
    <link rel="stylesheet" href="css/login.css">
</head>

<body>

    <!-- Left panel -->
    <div class="auth-panel">
        <h1>Sign in</h1>
        <p class="subtitle">Welcome back. Sign in to get started.</p>
        <hr class="divider">

        <?php if ($error): ?>
            <p class="error-msg"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="POST" action="index.php">
            <div class="form-group">
                <label>Email</label>
                <input type="text" name="identity" placeholder="Your email or username" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Your password" required>
            </div>
            <button type="submit" class="btn-primary">Sign in</button>
        </form>

        <p>Don't have an account? <a href="register.php">Register</a></p>
    </div>

    <!-- Right panel -->
    <div class="hero-panel"></div>

</body>

</html>
