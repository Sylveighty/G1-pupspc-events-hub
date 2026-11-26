<?php
require __DIR__ . '/../../includes/bootstrap.php';

require_super_admin();

$stmt = db()->prepare('SELECT * FROM organizations WHERE id = ?');
$stmt->execute([int_param($_GET, 'id') ?? 0]);
$org = $stmt->fetch();
if (!$org) {
    abort(404, 'That organization does not exist.');
}

$errors = [];
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    [$data, $errors] = organization_from_post($org);
    if (!$errors) {
        try {
            db()->prepare(
                'UPDATE organizations
                 SET acronym = ?, full_name = ?, slug = ?, course_college = ?, description = ?, logo_path = ?, is_active = ?
                 WHERE id = ?'
            )->execute([
                $data['acronym'], $data['full_name'], $data['slug'],
                $data['course_college'] !== '' ? $data['course_college'] : null,
                $data['description'] !== '' ? $data['description'] : null,
                $data['logo_path'], $data['is_active'], (int) $org['id'],
            ]);
        } catch (PDOException $ex) {
            delete_uploaded_file($data['new_logo']);
            throw $ex;
        }
        if ($org['logo_path'] !== $data['logo_path']) {
            delete_uploaded_file($org['logo_path']);
        }
        flash('success', 'Organization ' . $data['acronym'] . ' updated.');
        redirect('admin/organizations/index.php');
    }
}

$pageTitle = 'Edit ' . $org['acronym'];
$adminNav = 'organizations';
require __DIR__ . '/../../includes/admin_header.php';
?>

<section class="card admin-form-card">
    <div class="card-body">
        <?php require APP_ROOT . '/includes/admin/organization_fields.php'; ?>
    </div>
</section>

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
