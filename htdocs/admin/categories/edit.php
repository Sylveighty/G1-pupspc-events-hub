<?php
require __DIR__ . '/../../includes/bootstrap.php';

require_super_admin();

$id = int_param($_GET, 'id');
$stmt = db()->prepare('SELECT id, name FROM categories WHERE id = ?');
$stmt->execute([$id ?? 0]);
$category = $stmt->fetch();
if (!$category) {
    abort(404, 'That category does not exist.');
}

$errors = [];
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    $name = normalize_spaces(post_string('name'));
    if ($problem = category_name_problem($name, (int) $category['id'])) {
        $errors['name'] = $problem;
    } else {
        db()->prepare('UPDATE categories SET name = ? WHERE id = ?')->execute([$name, (int) $category['id']]);
        flash('success', 'Category updated.');
        redirect('admin/categories/index.php');
    }
}

$pageTitle = 'Edit category';
$adminNav = 'categories';
require __DIR__ . '/../../includes/admin_header.php';
?>

<section class="card admin-form-card">
    <div class="card-body">
        <form class="form" method="post" action="<?= e(url('admin/categories/edit.php?id=' . $category['id'])) ?>">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="name">Name <span class="required" aria-hidden="true">*</span></label>
                <input class="<?= e(input_class($errors, 'name')) ?>" id="name" name="name" type="text"
                       value="<?= e(old('name', $category['name'])) ?>" required minlength="2" maxlength="50"<?= error_attrs($errors, 'name') ?>>
                <?= field_error($errors, 'name') ?>
            </div>
            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Save changes</button>
                <a class="btn" href="<?= e(url('admin/categories/index.php')) ?>">Cancel</a>
            </div>
        </form>
    </div>
</section>

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
