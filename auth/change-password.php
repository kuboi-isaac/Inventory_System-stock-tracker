<?php
/**
 * Change own password
 */
require_once __DIR__ . '/../config.php';
require_login();

$pageTitle = 'Change Password';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $current      = $_POST['current_password'] ?? '';
    $newPassword  = $_POST['new_password'] ?? '';
    $confirm      = $_POST['confirm_password'] ?? '';

    $user = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $user->execute([current_user()['id']]);
    $user = $user->fetch();

    if (!$user || !password_verify($current, $user['password_hash'])) {
        $error = 'Your current password is incorrect.';
    } elseif (strlen($newPassword) < 8) {
        $error = 'New password must be at least 8 characters.';
    } elseif ($newPassword !== $confirm) {
        $error = 'New password and confirmation do not match.';
    } elseif (password_verify($newPassword, $user['password_hash'])) {
        $error = 'New password must be different from the current one.';
    } else {
        db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($newPassword, PASSWORD_DEFAULT), current_user()['id']]);
        audit_log('password_change', 'User changed their own password');
        $success = 'Your password has been updated successfully.';
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="card card-narrow">
    <h2>Change Password</h2>
    <p class="muted">Use a strong password that you do not use anywhere else.</p>

    <?php if ($error) { ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php } ?>
    <?php if ($success) { ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php } ?>

    <form method="post" class="form">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="current_password">Current Password</label>
            <input type="password" id="current_password" name="current_password" required>
        </div>
        <div class="form-group">
            <label for="new_password">New Password</label>
            <input type="password" id="new_password" name="new_password" minlength="8" required>
        </div>
        <div class="form-group">
            <label for="confirm_password">Confirm New Password</label>
            <input type="password" id="confirm_password" name="confirm_password" minlength="8" required>
        </div>
        <button type="submit" class="btn btn-primary">Update Password</button>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
