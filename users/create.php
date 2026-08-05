<?php
/**
 * Users - create
 */
require_once __DIR__ . '/../config.php';
require_permission('users.manage');

$pageTitle = 'Add User';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'clerk';

    $errors = [];
    if ($fullName === '') {
        $errors[] = 'Full name is required.';
    }
    if ($username === '') {
        $errors[] = 'Username is required.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if (!in_array($role, ['admin', 'clerk', 'manager'], true)) {
        $errors[] = 'Invalid role selected.';
    }

    if (empty($errors)) {
        try {
            db()->prepare('INSERT INTO users (full_name, username, password_hash, role, status) VALUES (?, ?, ?, ?, 1)')
                ->execute([$fullName, $username, password_hash($password, PASSWORD_DEFAULT), $role]);
            audit_log('user_create', 'Created user: ' . $username . ' (' . $role . ')');
            set_flash('success', 'User "' . $fullName . '" created.');
            redirect(BASE_URL . '/users/index.php');
        } catch (PDOException $e) {
            $errors[] = ($e->getCode() === '23000')
                ? 'This username is already taken.'
                : 'An error occurred while creating the user.';
        }
    }
    $error = implode(' ', $errors);
}

include __DIR__ . '/../includes/header.php';
?>

<div class="card card-narrow">
    <h2>Add User</h2>

    <?php if ($error) { ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php } ?>

    <form method="post" class="form">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="full_name">Full Name *</label>
            <input type="text" id="full_name" name="full_name" value="<?= old('full_name') ?>" required>
        </div>
        <div class="form-group">
            <label for="username">Username *</label>
            <input type="text" id="username" name="username" value="<?= old('username') ?>" required>
        </div>
        <div class="form-group">
            <label for="role">Role *</label>
            <select id="role" name="role" required>
                <option value="clerk" <?= old('role') === 'clerk' ? 'selected' : '' ?>>Store Clerk</option>
                <option value="manager" <?= old('role') === 'manager' ? 'selected' : '' ?>>Manager / Owner</option>
                <option value="admin" <?= old('role') === 'admin' ? 'selected' : '' ?>>Administrator</option>
            </select>
        </div>
        <div class="form-group">
            <label for="password">Password *</label>
            <input type="password" id="password" name="password" minlength="8" required>
            <p class="field-hint">Minimum 8 characters.</p>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Create User</button>
            <a href="<?= BASE_URL ?>/users/index.php" class="btn btn-ghost">Cancel</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
