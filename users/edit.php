<?php
/**
 * Users - edit (role change + password reset)
 */
require_once __DIR__ . '/../config.php';
require_permission('users.manage');

$pageTitle = 'Edit User';
$error = '';
$success = '';

$pdo = db();
$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    set_flash('error', 'User not found.');
    redirect(BASE_URL . '/users/index.php');
}

$isSelf = (int) $user['id'] === current_user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $fullName = trim($_POST['full_name'] ?? '');
    $role = $_POST['role'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $reset = isset($_POST['reset_password']);

    $errors = [];
    if ($fullName === '') {
        $errors[] = 'Full name is required.';
    }
    if ($isSelf && $role !== $user['role']) {
        $errors[] = 'You cannot change your own role from here. Ask another administrator.';
    }
    if (!in_array($role, ['admin', 'clerk', 'manager'], true)) {
        $errors[] = 'Invalid role selected.';
    }
    if ($reset && strlen($newPassword) < 8) {
        $errors[] = 'New password must be at least 8 characters.';
    }
    // Prevent deactivating self
    if ($isSelf && isset($_POST['status']) && (int) $_POST['status'] === 0) {
        $errors[] = 'You cannot deactivate your own account.';
    }

    if (empty($errors)) {
        $status = $isSelf ? 1 : ((int) ($_POST['status'] ?? 1));
        $pdo->prepare('UPDATE users SET full_name = ?, role = ?, status = ? WHERE id = ?')
            ->execute([$fullName, $role, $status, $id]);
        audit_log('user_update', 'Updated user #' . $id);

        if ($reset) {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($newPassword, PASSWORD_DEFAULT), $id]);
            audit_log('password_reset', 'Admin reset password for user #' . $id);
            $success = 'User updated and password reset.';
        } else {
            $success = 'User updated.';
        }

        // Refresh the in-memory user if editing self (name may have changed)
        if ($isSelf) {
            $user = $pdo->prepare('SELECT * FROM users WHERE id = ?');
            $user->execute([$id]);
            $user = $user->fetch();
            login_user($user);
        }
    }
    $error = implode(' ', $errors);
}

include __DIR__ . '/../includes/header.php';
?>

<div class="card card-narrow">
    <h2>Edit User: <?= e($user['full_name']) ?></h2>

    <?php if ($error) { ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php } ?>
    <?php if ($success) { ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php } ?>

    <form method="post" class="form">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="full_name">Full Name *</label>
            <input type="text" id="full_name" name="full_name" value="<?= e($_POST['full_name'] ?? $user['full_name']) ?>" required>
        </div>
        <div class="form-group">
            <label>Username</label>
            <input type="text" value="<?= e($user['username']) ?>" disabled>
            <p class="field-hint">Usernames cannot be changed.</p>
        </div>
        <div class="form-group">
            <label for="role">Role *</label>
            <select id="role" name="role" <?= $isSelf ? 'disabled' : '' ?>>
                <?php foreach (['clerk' => 'Store Clerk', 'manager' => 'Manager / Owner', 'admin' => 'Administrator'] as $value => $label) { ?>
                    <option value="<?= e($value) ?>" <?= $user['role'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php } ?>
            </select>
            <?php if ($isSelf) { ?>
                <input type="hidden" name="role" value="<?= e($user['role']) ?>">
            <?php } ?>
        </div>
        <?php if (!$isSelf) { ?>
        <div class="form-group">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="1" <?= (int) $user['status'] === 1 ? 'selected' : '' ?>>Active</option>
                <option value="0" <?= (int) $user['status'] === 0 ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
        <?php } ?>
        <div class="form-group">
            <label for="new_password">Reset Password</label>
            <input type="password" id="new_password" name="new_password" minlength="8" placeholder="Leave blank to keep current password">
            <p class="field-hint">Enter a new password (min 8 chars) to reset it.</p>
        </div>
        <div class="form-group form-check">
            <label>
                <input type="checkbox" name="reset_password" value="1">
                Reset password to the value above
            </label>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="<?= BASE_URL ?>/users/index.php" class="btn btn-ghost">Cancel</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
