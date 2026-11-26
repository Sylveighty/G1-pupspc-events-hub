<?php
require __DIR__ . '/../../includes/bootstrap.php';

require_super_admin();
$errors = [];

// Add a category.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    $name = normalize_spaces(post_string('name'));
    if ($problem = category_name_problem($name, null)) {
        $errors['name'] = $problem;
    } else {
        db()->prepare('INSERT INTO categories (name) VALUES (?)')->execute([$name]);
        flash('success', 'Category "' . $name . '" added.');
        redirect('admin/categories/index.php');
    }
}

$categories = db()->query(
    'SELECT c.id, c.name, c.created_at, COUNT(ev.id) AS event_count
     FROM categories c LEFT JOIN events ev ON ev.category_id = c.id
     GROUP BY c.id, c.name, c.created_at
     ORDER BY c.name'
)->fetchAll();

$pageTitle = 'Categories';
$adminNav = 'categories';
require __DIR__ . '/../../includes/admin_header.php';
?>

<div class="grid grid-2 admin-split">
    <section class="card">
        <div class="card-header"><h2>All categories</h2></div>
        <?php if (!$categories): ?>
            <div class="empty-state"><h3>No categories yet</h3><p>Add the first one with the form.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table table-compact">
                    <thead>
                        <tr><th scope="col">Name</th><th scope="col" class="num">Events</th><th scope="col" class="actions">Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $category): ?>
                            <tr>
                                <td><?= e($category['name']) ?></td>
                                <td class="num"><?= e($category['event_count']) ?></td>
                                <td class="actions">
                                    <a class="btn btn-sm" href="<?= e(url('admin/categories/edit.php?id=' . $category['id'])) ?>">Edit</a>
                                    <form class="inline-form" method="post" action="<?= e(url('admin/categories/delete.php')) ?>"
                                          data-confirm="Delete the category &quot;<?= e($category['name']) ?>&quot;?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= e($category['id']) ?>">
                                        <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="card-header"><h2>Add a category</h2></div>
        <div class="card-body">
            <form class="form" method="post" action="<?= e(url('admin/categories/index.php')) ?>">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="name">Name <span class="required" aria-hidden="true">*</span></label>
                    <input class="<?= e(input_class($errors, 'name')) ?>" id="name" name="name" type="text"
                           value="<?= e(old('name')) ?>" required minlength="2" maxlength="50"<?= error_attrs($errors, 'name') ?>>
                    <?= field_error($errors, 'name') ?>
                </div>
                <div class="form-actions">
                    <button class="btn btn-primary" type="submit">Add category</button>
                </div>
            </form>
        </div>
    </section>
</div>

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
