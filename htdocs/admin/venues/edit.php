<?php
require __DIR__ . '/../../includes/bootstrap.php';

require_super_admin();

$stmt = db()->prepare('SELECT id, name, location, max_capacity FROM venues WHERE id = ?');
$stmt->execute([int_param($_GET, 'id') ?? 0]);
$venue = $stmt->fetch();
if (!$venue) {
    abort(404, 'That venue does not exist.');
}

$errors = [];
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    [$data, $errors] = venue_from_post((int) $venue['id']);
    if (!$errors) {
        db()->prepare('UPDATE venues SET name = ?, location = ?, max_capacity = ? WHERE id = ?')
            ->execute([$data['name'], $data['location'] !== '' ? $data['location'] : null, $data['max_capacity'], (int) $venue['id']]);
        flash('success', 'Venue updated.');
        redirect('admin/venues/index.php');
    }
}

$pageTitle = 'Edit venue';
$adminNav = 'venues';
require __DIR__ . '/../../includes/admin_header.php';
?>

<section class="card admin-form-card">
    <div class="card-body">
        <?php require APP_ROOT . '/includes/admin/venue_fields.php'; ?>
    </div>
</section>

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
