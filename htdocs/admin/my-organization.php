<?php
require __DIR__ . '/../includes/bootstrap.php';

/*
 * My organization: org admins edit their own organization's public profile
 * (full name, course or college, description, logo). The acronym and Active
 * stay with super admins, who use Admin > Organizations instead.
 */
$user = require_admin();
if ($user['role'] === 'super_admin') {
    redirect('admin/organizations/index.php');
}

$orgIds = admin_org_ids() ?? [];
$myOrgs = [];
if ($orgIds) {
    $stmt = db()->prepare(
        'SELECT * FROM organizations WHERE id IN (' . implode(',', array_fill(0, count($orgIds), '?')) . ') ORDER BY acronym'
    );
    $stmt->execute($orgIds);
    $myOrgs = $stmt->fetchAll();
}

// An org admin of several organizations picks one with ?id=; the default is the first.
$org = $myOrgs[0] ?? null;
$requestedId = int_param($_GET, 'id');
if ($requestedId !== null) {
    if (!can_manage_org($requestedId)) {
        abort(403, 'You can only edit your own organization.');
    }
    foreach ($myOrgs as $o) {
        if ((int) $o['id'] === $requestedId) {
            $org = $o;
        }
    }
}

$errors = [];
if ($org && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    [$data, $errors] = organization_from_post($org, true);
    if (!$errors) {
        try {
            db()->prepare(
                'UPDATE organizations SET full_name = ?, course_college = ?, description = ?, logo_path = ? WHERE id = ?'
            )->execute([
                $data['full_name'],
                $data['course_college'] !== '' ? $data['course_college'] : null,
                $data['description'] !== '' ? $data['description'] : null,
                $data['logo_path'], (int) $org['id'],
            ]);
        } catch (PDOException $ex) {
            delete_uploaded_file($data['new_logo']);
            throw $ex;
        }
        if ($org['logo_path'] !== $data['logo_path']) {
            delete_uploaded_file($org['logo_path']);
        }
        flash('success', $org['acronym'] . ' profile updated.');
        redirect('admin/my-organization.php?id=' . $org['id']);
    }
}

$pageTitle = $org ? 'My organization: ' . $org['acronym'] : 'My organization';
$adminNav = 'my-organization';
require __DIR__ . '/../includes/admin_header.php';
?>

<?php if (!$org): ?>
    <div class="empty-state">
        <h2>No organization assigned</h2>
        <p>Ask a super admin to assign you to your organization.</p>
    </div>
<?php else: ?>
    <?php if (count($myOrgs) > 1): ?>
        <nav class="cluster" aria-label="Your organizations">
            <?php foreach ($myOrgs as $o): ?>
                <a class="btn btn-sm<?= (int) $o['id'] === (int) $org['id'] ? ' btn-primary' : '' ?>"
                   href="<?= e(url('admin/my-organization.php?id=' . $o['id'])) ?>"<?= (int) $o['id'] === (int) $org['id'] ? ' aria-current="page"' : '' ?>><?= e($o['acronym']) ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>

    <p class="muted">
        This is what students see on
        <a href="<?= e(url('org.php?slug=' . $org['slug'])) ?>">the <?= e($org['acronym']) ?> profile page</a>
        and on its event pages and certificates.
    </p>
    <?php if ((int) $org['is_active'] !== 1): ?>
        <div class="alert alert-warning" role="note">
            <?= e($org['acronym']) ?> is inactive, so its profile and events are hidden from the public site. Ask a super admin to activate it.
        </div>
    <?php endif; ?>

    <?php $profileOnly = true; require APP_ROOT . '/includes/admin/organization_fields.php'; ?>
<?php endif; ?>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
