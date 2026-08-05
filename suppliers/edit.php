<?php
/**
 * Suppliers - edit
 */
require_once __DIR__ . '/../config.php';
require_permission('suppliers.manage');

$pageTitle = 'Edit Supplier';
$error = '';

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM suppliers WHERE id = ?');
$stmt->execute([$id]);
$supplier = $stmt->fetch();

if (!$supplier) {
    set_flash('error', 'Supplier not found.');
    redirect(BASE_URL . '/suppliers/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = trim($_POST['supplier_name'] ?? '');
    $contact = trim($_POST['contact_person'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');

    $errors = [];
    if ($name === '') {
        $errors[] = 'Supplier name is required.';
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }

    if (empty($errors)) {
        try {
            db()->prepare(
                'UPDATE suppliers SET supplier_name = ?, contact_person = ?, phone = ?, email = ?, address = ? WHERE id = ?'
            )->execute([$name, $contact, $phone, $email, $address, $id]);
            audit_log('supplier_update', 'Updated supplier #' . $id);
            set_flash('success', 'Supplier updated.');
            redirect(BASE_URL . '/suppliers/index.php');
        } catch (PDOException $e) {
            $errors[] = ($e->getCode() === '23000')
                ? 'A supplier with this name already exists.'
                : 'An error occurred while saving the supplier.';
        }
    }
    $error = implode(' ', $errors);
}

include __DIR__ . '/../includes/header.php';
?>

<div class="card card-narrow">
    <h2>Edit Supplier</h2>

    <?php if ($error) { ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php } ?>

    <form method="post" class="form">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="supplier_name">Supplier Name *</label>
            <input type="text" id="supplier_name" name="supplier_name" value="<?= e($supplier['supplier_name']) ?>" required>
        </div>
        <div class="form-group">
            <label for="contact_person">Contact Person</label>
            <input type="text" id="contact_person" name="contact_person" value="<?= e($supplier['contact_person']) ?>">
        </div>
        <div class="form-group">
            <label for="phone">Phone</label>
            <input type="text" id="phone" name="phone" value="<?= e($supplier['phone']) ?>">
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e($supplier['email']) ?>">
        </div>
        <div class="form-group">
            <label for="address">Address</label>
            <input type="text" id="address" name="address" value="<?= e($supplier['address']) ?>">
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="<?= BASE_URL ?>/suppliers/index.php" class="btn btn-ghost">Cancel</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
