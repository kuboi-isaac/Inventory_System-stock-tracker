<?php
/**
 * Stock-Out - record items sold or issued
 */
require_once __DIR__ . '/../config.php';
require_permission('stock.manage');

$pageTitle = 'Record Stock Out';
$error = '';

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $productId = (int) ($_POST['product_id'] ?? 0);
    $quantity = (int) ($_POST['quantity'] ?? 0);
    $issuedTo = trim($_POST['issued_to'] ?? '');
    $reference = trim($_POST['reference_no'] ?? '');
    $dateIssued = $_POST['date_issued'] ?? date('Y-m-d');
    $notes = trim($_POST['notes'] ?? '');

    $errors = [];
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$productId]);
    $product = $stmt->fetch();

    if (!$product) {
        $errors[] = 'Please select a valid product.';
    }
    if ($quantity <= 0) {
        $errors[] = 'Quantity issued must be greater than zero.';
    }
    if ($product && $quantity > (int) $product['quantity']) {
        $errors[] = 'Insufficient stock. Only ' . (int) $product['quantity'] . ' unit(s) of "' . $product['product_name'] . '" are available.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // 1. Record stock-out entry
            $pdo->prepare(
                'INSERT INTO stock_out (product_id, quantity_issued, issued_to, issued_by, date_issued, reference_no, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([$productId, $quantity, $issuedTo, current_user()['id'], $dateIssued, $reference, $notes]);

            // 2. Decrease product quantity
            $pdo->prepare('UPDATE products SET quantity = quantity - ? WHERE id = ?')
                ->execute([$quantity, $productId]);

            // 3. Unified transaction record for reporting
            $pdo->prepare(
                'INSERT INTO transactions (product_id, transaction_type, quantity, unit_cost, reference_no, user_id, transaction_date, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $productId,
                'out',
                $quantity,
                $product['selling_price'],
                $reference,
                current_user()['id'],
                $dateIssued,
                $notes,
            ]);

            $pdo->commit();
            audit_log('stock_out', 'Stock-out of ' . $quantity . ' x ' . $product['product_name'] . ' (ref: ' . $reference . ')');
            set_flash('success', 'Stock issued: ' . $quantity . ' x "' . $product['product_name'] . '".');
            redirect(BASE_URL . '/stock-out/index.php');
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'An error occurred while recording stock out: ' . $e->getMessage();
        }
    }
    $error = implode(' ', $errors);
}

// Only show products that have stock available
$products = $pdo->query(
    'SELECT p.id, p.product_name, p.product_code, p.quantity, p.reorder_level, p.selling_price
     FROM products p WHERE p.quantity > 0 ORDER BY p.product_name'
)->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="card card-narrow">
    <h2>Record Stock Out</h2>
    <p class="muted">Record items sold or issued out. The product quantity is reduced automatically.</p>

    <?php if ($error) { ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php } ?>
    <?php if (empty($products)) { ?>
        <div class="alert alert-warning">No products with available stock. <a href="<?= BASE_URL ?>/stock-in/create.php">Record a stock in first</a>.</div>
    <?php } ?>

    <form method="post" class="form">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="product_id">Product *</label>
            <select id="product_id" name="product_id" required>
                <option value="">-- Select product --</option>
                <?php foreach ($products as $p) { ?>
                    <option value="<?= (int) $p['id'] ?>" <?= (int) old('product_id', '') === (int) $p['id'] ? 'selected' : '' ?>>
                        <?= e($p['product_name']) ?> (<?= e($p['product_code']) ?> &middot; in stock: <?= (int) $p['quantity'] ?>)
                    </option>
                <?php } ?>
            </select>
        </div>
        <div class="form-group">
            <label for="quantity">Quantity Issued *</label>
            <input type="number" id="quantity" name="quantity" min="1" value="<?= old('quantity', '1') ?>" required>
        </div>
        <div class="form-group">
            <label for="issued_to">Issued To</label>
            <input type="text" id="issued_to" name="issued_to" value="<?= old('issued_to') ?>" placeholder="Customer / department name">
        </div>
        <div class="form-group">
            <label for="reference_no">Reference No.</label>
            <input type="text" id="reference_no" name="reference_no" value="<?= old('reference_no') ?>" placeholder="e.g. SALE-0001">
        </div>
        <div class="form-group">
            <label for="date_issued">Date Issued *</label>
            <input type="date" id="date_issued" name="date_issued" value="<?= e($_POST['date_issued'] ?? date('Y-m-d')) ?>" required>
        </div>
        <div class="form-group">
            <label for="notes">Notes</label>
            <textarea id="notes" name="notes" rows="2"><?= old('notes') ?></textarea>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Stock Out</button>
            <a href="<?= BASE_URL ?>/stock-out/index.php" class="btn btn-ghost">Cancel</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
