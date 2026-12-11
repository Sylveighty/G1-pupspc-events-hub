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

$stmt = db()->prepare(
    'SELECT u.id, u.full_name, u.email, u.student_no, u.is_active, oa.assigned_at
     FROM org_admins oa JOIN users u ON u.id = oa.user_id
     WHERE oa.organization_id = ? ORDER BY u.full_name'
);
$stmt->execute([(int) $org['id']]);
$orgAdmins = $stmt->fetchAll();

$pageTitle = 'Edit ' . $org['acronym'];
$adminNav = 'organizations';
require __DIR__ . '/../../includes/admin_header.php';
?>

<?php require APP_ROOT . '/includes/admin/organization_fields.php'; ?>

<section id="org-admins">
    <h2>Org admins of <?= e($org['acronym']) ?></h2>
    <p class="muted">Org admins can manage this organization's events, registrations, check-in and certificates, and nothing else.</p>
    <?php if (!$orgAdmins): ?>
        <p>No org admins yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Assigned</th><th scope="col" class="actions">Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($orgAdmins as $a): ?>
                        <tr>
                            <td><a href="<?= e(url('admin/users/view.php?id=' . $a['id'])) ?>"><?= e($a['full_name']) ?></a><?= (int) $a['is_active'] === 1 ? '' : ' <span class="badge badge-cancelled">Deactivated</span>' ?></td>
                            <td><?= e($a['email']) ?></td>
                            <td class="nowrap"><?= e(format_datetime($a['assigned_at'])) ?></td>
                            <td class="actions">
                                <form class="inline-form" method="post" action="<?= e(url('admin/organizations/admins.php')) ?>"
                                      data-confirm="Remove <?= e($a['full_name']) ?> as an admin of <?= e($org['acronym']) ?>?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="organization_id" value="<?= e($org['id']) ?>">
                                    <input type="hidden" name="user_id" value="<?= e($a['id']) ?>">
                                    <button class="btn btn-sm btn-danger" type="submit" name="action" value="remove">Remove</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <form class="form" method="post" action="<?= e(url('admin/organizations/admins.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="organization_id" value="<?= e($org['id']) ?>">
        <div class="form-group">
            <label for="identifier">Assign an org admin</label>
            <input class="input" id="identifier" name="identifier" type="text" required maxlength="150"
                   placeholder="Email or student number" aria-describedby="identifier-hint">
            <p class="form-hint" id="identifier-hint">The account must already exist. Assigning sets its role to Org admin.</p>
        </div>
        <button class="btn btn-primary" type="submit" name="action" value="assign">Assign</button>
    </form>
    <p>No account yet? <a href="<?= e(url('admin/organizations/new-admin.php?org=' . $org['id'])) ?>">Create an org admin account</a> for <?= e($org['acronym']) ?>.</p>
</section>

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
