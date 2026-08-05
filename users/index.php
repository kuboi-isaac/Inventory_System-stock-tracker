<?php
/**
 * Users - list + activate/deactivate + delete
 */
require_once __DIR__ . '/../config.php';
require_permission('users.manage');

$pageTitle = 'Users';

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    // Never allow an admin to modify their own account from this screen
    if ($id === current_user()['id']) {
        set_flash('error', 'You cannot modify your own account here.');
        redirect(BASE_URL . '/users/index.php');
    }

    if ($action === 'toggle') {
        $stmt = $pdo->prepare('SELECT status FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $status = (int) $stmt->fetchColumn();
        $pdo->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$status ? 0 : 1, $id]);
        audit_log('user_toggle', 'Toggled status of user #' . $id);
        set_flash('success', 'User status updated.');
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
        audit_log('user_delete', 'Deleted user #' . $id);
        set_flash('success', 'User deleted.');
    }
    redirect(BASE_URL . '/users/index.php');
}

$search = trim($_GET['search'] ?? '');
$roleFilter = trim($_GET['role'] ?? '');

$sql = 'SELECT u.*,
        (SELECT COUNT(*) FROM transactions t WHERE t.user_id = u.id) AS tx_count
        FROM users u';
$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(u.full_name LIKE ? OR u.username LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like);
}
if (in_array($roleFilter, ['admin', 'clerk', 'manager'], true)) {
    $where[] = 'u.role = ?';
    $params[] = $roleFilter;
}
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY u.full_name ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-toolbar">
    <form method="get" class="search-form">
        <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search users...">
        <select name="role">
            <option value="">All Roles</option>
            <?php foreach (['admin', 'manager', 'clerk'] as $role) { ?>
                <option value="<?= e($role) ?>" <?= $roleFilter === $role ? 'selected' : '' ?>><?= e(role_label($role)) ?></option>
            <?php } ?>
        </select>
        <button class="btn btn-primary btn-sm" type="submit">Filter</button>
        <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/users/index.php">Clear</a>
    </form>
    <a href="<?= BASE_URL ?>/users/create.php" class="btn btn-primary">+ Add User</a>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Full Name</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Transactions</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u) { ?>
                    <tr>
                        <td><?= (int) $u['id'] ?></td>
                        <td>
                            <strong><?= e($u['full_name']) ?></strong>
                            <?php if ((int) $u['id'] === current_user()['id']) { ?>
                                <span class="badge badge-info">you</span>
                            <?php } ?>
                        </td>
                        <td><?= e($u['username']) ?></td>
                        <td><span class="badge badge-<?= $u['role'] === 'admin' ? 'purple' : ($u['role'] === 'manager' ? 'info' : 'muted') ?>"><?= e(role_label($u['role'])) ?></span></td>
                        <td><?= (int) $u['tx_count'] ?></td>
                        <td>
                            <span class="badge <?= (int) $u['status'] === 1 ? 'badge-success' : 'badge-danger' ?>">
                                <?= (int) $u['status'] === 1 ? 'Active' : 'Inactive' ?>
                            </span>
                        </td>
                        <td><?= format_date($u['created_at']) ?></td>
                        <td class="text-right">
                            <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/users/edit.php?id=<?= (int) $u['id'] ?>">Edit</a>
                            <?php if ((int) $u['id'] !== current_user()['id']) { ?>
                                <form method="post" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                    <input type="hidden" name="action" value="toggle">
                                    <button class="btn btn-sm <?= (int) $u['status'] === 1 ? 'btn-warning' : 'btn-success' ?>" type="submit">
                                        <?= (int) $u['status'] === 1 ? 'Deactivate' : 'Activate' ?>
                                    </button>
                                </form>
                                <form method="post" class="inline-form" onsubmit="return confirm('Delete this user? Their transactions will lose the user reference.');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                                </form>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
