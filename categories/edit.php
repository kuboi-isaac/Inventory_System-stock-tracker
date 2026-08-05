<?php
/**
 * Categories - edit
 */
require_once __DIR__ . '/../config.php';
require_permission('categories.manage');

$pageTitle = 'Edit Category';
$error = '';

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM categories WHERE id = ?');
$stmt->execute([$id]);
$category = $stmt->fetch();

if (!$category) {
    set_flash('error', 'Category not found.');
    redirect(BASE_URL . '/categories/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($name === '') {
        $error = 'Category name is required.';
    } else {
        try {
            db()->prepare('UPDATE categories SET name = ?, description = ? WHERE id = ?')
                ->execute([$name, $description, $id]);
            audit_log('category_update', 'Updated category #' . $id);
            set_flash('success', 'Category updated.');
            redirect(BASE_URL . '/categories/index.php');
        } catch (PDOException $e) {
            $error = ($e->getCode() === '23000')
                ? 'A category with this name already exists.'
                : 'An error occurred while saving the category.';
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="card card-narrow">
    <h2>Edit Category</h2>

    <?php if ($error) { ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php } ?>

    <form method="post" class="form">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="name">Category Name *</label>
            <input type="text" id="name" name="name" value="<?= e($category['name']) ?>" required>
        </div>
        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="3"><?= e($category['description']) ?></textarea>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="<?= BASE_URL ?>/categories/index.php" class="btn btn-ghost">Cancel</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
