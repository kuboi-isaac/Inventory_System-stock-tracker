<?php
/**
 * Suppliers - create
 */
require_once __DIR__ . '/../config.php';
require_permission('suppliers.manage');

$pageTitle = 'Add Supplier';
$error = '';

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
                'INSERT INTO suppliers (supplier_name, contact_person, phone, email, address) VALUES (?, ?, ?, ?, ?)'
            )->execute([$name, $contact, $phone, $email, $address]);
            audit_log('supplier_create', 'Created supplier: ' . $name);
            set_flash('success', 'Supplier "' . $name . '" added.');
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
    <h2>Add Supplier</h2>

    <?php if ($error) { ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php } ?>

    <form method="post" class="form">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="supplier_name">Supplier Name *</label>
            <input type="text" id="supplier_name" name="supplier_name" value="<?= old('supplier_name') ?>" required>
        </div>
        <div class="form-group">
            <label for="contact_person">Contact Person</label>
            <input type="text" id="contact_person" name="contact_person" value="<?= old('contact_person') ?>">
        </div>
        <div class="form-group">
            <label for="phone">Phone</label>
            <input type="text" id="phone" name="phone" value="<?= old('phone') ?>">
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= old('email') ?>">
        </div>
        <div class="form-group">
            <label for="address">Address</label>
            <input type="text" id="address" name="address" value="<?= old('address') ?>">
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Supplier</button>
            <a href="<?= BASE_URL ?>/suppliers/index.php" class="btn btn-ghost">Cancel</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
