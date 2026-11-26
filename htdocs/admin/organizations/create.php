<?php
require __DIR__ . '/../../includes/bootstrap.php';

require_super_admin();
$org = null;
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    [$data, $errors] = organization_from_post(null);
    if (!$errors) {
        try {
            db()->prepare(
                'INSERT INTO organizations (acronym, full_name, slug, course_college, description, logo_path, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $data['acronym'], $data['full_name'], $data['slug'],
                $data['course_college'] !== '' ? $data['course_college'] : null,
                $data['description'] !== '' ? $data['description'] : null,
                $data['logo_path'], $data['is_active'],
            ]);
        } catch (PDOException $ex) {
            delete_uploaded_file($data['new_logo']);
            throw $ex;
        }
        flash('success', 'Organization ' . $data['acronym'] . ' added.');
        redirect('admin/organizations/index.php');
    }
}

$pageTitle = 'Add organization';
$adminNav = 'organizations';
require __DIR__ . '/../../includes/admin_header.php';
?>

<section class="card admin-form-card">
    <div class="card-body">
        <?php require APP_ROOT . '/includes/admin/organization_fields.php'; ?>
    </div>
</section>

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
