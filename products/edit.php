<?php
/**
 * Products - edit
 */
require_once __DIR__ . '/../config.php';
require_permission('products.manage');

$pageTitle = 'Edit Product';
$error = '';

$pdo = db();
$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    set_flash('error', 'Product not found.');
    redirect(BASE_URL . '/products/index.php');
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$suppliers = $pdo->query('SELECT id, supplier_name FROM suppliers ORDER BY supplier_name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $productCode = trim($_POST['product_code'] ?? '');
    $productName = trim($_POST['product_name'] ?? '');
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $supplierId = (int) ($_POST['supplier_id'] ?? 0);
    $buyingPrice = (float) ($_POST['buying_price'] ?? 0);
    $sellingPrice = (float) ($_POST['selling_price'] ?? 0);
    $quantity = (int) ($_POST['quantity'] ?? 0);
    $reorderLevel = (int) ($_POST['reorder_level'] ?? 5);
    $description = trim($_POST['description'] ?? '');
    $dateAdded = $_POST['date_added'] ?? date('Y-m-d');

    $errors = [];
    if ($productName === '') {
        $errors[] = 'Product name is required.';
    }
    if ($categoryId <= 0) {
        $errors[] = 'Please select a category.';
    }
    if ($productCode === '') {
        $errors[] = 'Product code is required.';
    }
    if ($buyingPrice < 0 || $sellingPrice < 0) {
        $errors[] = 'Prices cannot be negative.';
    }
    if ($quantity < 0) {
        $errors[] = 'Quantity cannot be negative.';
    }

    if (empty($errors)) {
        try {
            db()->prepare(
                'UPDATE products SET product_code = ?, product_name = ?, category_id = ?, supplier_id = ?,
                 buying_price = ?, selling_price = ?, quantity = ?, reorder_level = ?, description = ?, date_added = ?
                 WHERE id = ?'
            )->execute([$productCode, $productName, $categoryId, $supplierId ?: null, $buyingPrice, $sellingPrice, $quantity, $reorderLevel, $description, $dateAdded, $id]);
            audit_log('product_update', 'Updated product #' . $id . ' (' . $productName . ')');
            set_flash('success', 'Product updated.');
            redirect(BASE_URL . '/products/index.php');
        } catch (PDOException $e) {
            $errors[] = ($e->getCode() === '23000')
                ? 'A product with this code already exists.'
                : 'An error occurred while saving the product.';
        }
    }
    $error = implode(' ', $errors);
}

include __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <h2>Edit Product: <?= e($product['product_name']) ?></h2>

    <?php if ($error) { ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php } ?>

    <form method="post" class="form form-grid">
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="product_code">Product Code *</label>
            <input type="text" id="product_code" name="product_code" value="<?= e($_POST['product_code'] ?? $product['product_code']) ?>" required>
        </div>
        <div class="form-group">
            <label for="product_name">Product Name *</label>
            <input type="text" id="product_name" name="product_name" value="<?= e($_POST['product_name'] ?? $product['product_name']) ?>" required>
        </div>
        <div class="form-group">
            <label for="category_id">Category *</label>
            <select id="category_id" name="category_id" required>
                <option value="">-- Select category --</option>
                <?php foreach ($categories as $cat) { ?>
                    <option value="<?= (int) $cat['id'] ?>" <?= (int) ($_POST['category_id'] ?? $product['category_id']) === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                <?php } ?>
            </select>
        </div>
        <div class="form-group">
            <label for="supplier_id">Supplier</label>
            <select id="supplier_id" name="supplier_id">
                <option value="0">-- None --</option>
                <?php foreach ($suppliers as $sup) { ?>
                    <option value="<?= (int) $sup['id'] ?>" <?= (int) ($_POST['supplier_id'] ?? $product['supplier_id']) === (int) $sup['id'] ? 'selected' : '' ?>><?= e($sup['supplier_name']) ?></option>
                <?php } ?>
            </select>
        </div>
        <div class="form-group">
            <label for="buying_price">Buying Price (UGX) *</label>
            <input type="number" id="buying_price" name="buying_price" min="0" step="0.01" value="<?= e($_POST['buying_price'] ?? $product['buying_price']) ?>" required>
        </div>
        <div class="form-group">
            <label for="selling_price">Selling Price (UGX) *</label>
            <input type="number" id="selling_price" name="selling_price" min="0" step="0.01" value="<?= e($_POST['selling_price'] ?? $product['selling_price']) ?>" required>
        </div>
        <div class="form-group">
            <label for="quantity">Current Quantity</label>
            <input type="number" id="quantity" name="quantity" min="0" value="<?= e($_POST['quantity'] ?? $product['quantity']) ?>">
            <p class="field-hint">Stock adjustments should normally be done via Stock In / Stock Out.</p>
        </div>
        <div class="form-group">
            <label for="reorder_level">Reorder Level</label>
            <input type="number" id="reorder_level" name="reorder_level" min="0" value="<?= e($_POST['reorder_level'] ?? $product['reorder_level']) ?>">
        </div>
        <div class="form-group">
            <label for="date_added">Date Added</label>
            <input type="date" id="date_added" name="date_added" value="<?= e($_POST['date_added'] ?? $product['date_added']) ?>">
        </div>
        <div class="form-group form-group-full">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="3"><?= e($_POST['description'] ?? $product['description']) ?></textarea>
        </div>
        <div class="form-actions form-group-full">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="<?= BASE_URL ?>/products/index.php" class="btn btn-ghost">Cancel</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
