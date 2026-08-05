<?php
/**
 * Login page
 */
require_once __DIR__ . '/../config.php';

// Already logged in -> dashboard
if (current_user() !== null) {
    redirect(BASE_URL . '/dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && (int) $user['status'] === 1 && password_verify($password, $user['password_hash'])) {
            login_user($user);
            redirect(BASE_URL . '/dashboard.php');
        }

        $error = 'Invalid username or password, or the account is deactivated.';
        audit_log('login_failed', 'Failed login attempt for username: ' . $username);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | StockTrack Inventory</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="auth-body">
    <div class="auth-card">
        <div class="auth-brand">
            <svg class="brand-logo" viewBox="0 0 24 24" fill="currentColor"><path d="M3 3h2v14h14v2H5a2 2 0 01-2-2V3zm4 3h2v2H7V6zm4 0h2v2h-2V6zm4 0h2v2h-2v-2zM7 10h2v2H7v-2zm4 0h2v2h-2v-2zm4 0h2v2h-2v-2zM7 14h2v2H7v-2zm4 0h2v2h-2v-2z"/></svg>
            <h1>StockTrack</h1>
            <p>Inventory Management System</p>
        </div>

        <?php if ($error) { ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php } ?>

        <form method="post" class="form">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?= old('username') ?>" autofocus required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Sign In</button>
        </form>
    </div>
</body>
</html>
