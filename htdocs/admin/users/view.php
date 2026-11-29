<?php
require __DIR__ . '/../../includes/bootstrap.php';

$actor = require_super_admin();
$target = admin_user_from_request($_GET);

// A temporary password set by reset-password.php is shown once, then forgotten.
$tempPassword = null;
if (isset($_SESSION['_temp_password']) && (int) $_SESSION['_temp_password']['user_id'] === (int) $target['id']) {
    $tempPassword = $_SESSION['_temp_password']['password'];
}
unset($_SESSION['_temp_password']);

$stmt = db()->prepare(
    'SELECT r.id, r.status, r.registered_at, r.checked_in_at, ev.id AS event_id, ev.title, ev.start_at, o.acronym, c.certificate_no
     FROM registrations r
     JOIN events ev ON ev.id = r.event_id
     JOIN organizations o ON o.id = ev.organization_id
     LEFT JOIN certificates c ON c.registration_id = r.id
     WHERE r.user_id = ?
     ORDER BY ev.start_at DESC'
);
$stmt->execute([(int) $target['id']]);
$history = $stmt->fetchAll();

$stmt = db()->prepare(
    'SELECT o.acronym, o.id FROM org_admins oa JOIN organizations o ON o.id = oa.organization_id WHERE oa.user_id = ? ORDER BY o.acronym'
);
$stmt->execute([(int) $target['id']]);
$managedOrgs = $stmt->fetchAll();

$isSelf = (int) $target['id'] === (int) $actor['id'];
$deleteBlocked = user_lockout_problem($target, $actor, $target['role'], (int) $target['is_active'], true);

$pageTitle = $target['full_name'];
$adminNav = 'users';
require __DIR__ . '/../../includes/admin_header.php';
?>

<p><a href="<?= e(url('admin/users/index.php')) ?>">&larr; All users</a></p>

<?php if ($tempPassword !== null): ?>
    <div class="alert alert-warning" role="alert">
        Temporary password for <?= e($target['full_name']) ?>: <strong class="mono"><?= e($tempPassword) ?></strong><br>
        Give it to the user now. It is shown only once. They should change it after logging in.
    </div>
<?php endif; ?>

<dl class="detail-list">
    <div><dt>Full name</dt><dd><?= e($target['full_name']) ?></dd></div>
    <div><dt>Email</dt><dd><?= e($target['email']) ?></dd></div>
    <div><dt>Student number</dt><dd><?= e($target['student_no']) ?></dd></div>
    <div><dt>Course and section</dt><dd><?= e($target['course_section']) ?></dd></div>
    <div><dt>Role</dt><dd><?= e(USER_ROLES[$target['role']]) ?><?php if ($managedOrgs): ?> of <?= e(implode(', ', array_column($managedOrgs, 'acronym'))) ?><?php endif; ?></dd></div>
    <div><dt>Account</dt><dd><?= (int) $target['is_active'] === 1 ? 'Active' : 'Deactivated' ?></dd></div>
    <div><dt>Registered</dt><dd><?= e(format_datetime($target['created_at'])) ?></dd></div>
</dl>

<p class="cluster">
    <a class="btn btn-primary" href="<?= e(url('admin/users/edit.php?id=' . $target['id'])) ?>">Edit user</a>
    <?php if (!$isSelf): ?>
        <form class="inline-form" method="post" action="<?= e(url('admin/users/reset-password.php')) ?>"
              data-confirm="Reset the password of <?= e($target['full_name']) ?>? Their current password stops working.">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e($target['id']) ?>">
            <button class="btn" type="submit">Reset password</button>
        </form>
    <?php endif; ?>
    <?php if ($deleteBlocked === null): ?>
        <form class="inline-form" method="post" action="<?= e(url('admin/users/delete.php')) ?>"
              data-confirm="Delete <?= e($target['full_name']) ?>? Their <?= e(count($history)) ?> registration(s) and certificates are deleted too. This cannot be undone.">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e($target['id']) ?>">
            <button class="btn btn-danger" type="submit">Delete user</button>
        </form>
    <?php else: ?>
        <span class="small muted"><?= e($deleteBlocked) ?></span>
    <?php endif; ?>
</p>

<section>
    <h2>Registration history</h2>
    <?php if (!$history): ?>
        <p class="muted">No registrations.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th scope="col">Event</th><th scope="col">Starts</th><th scope="col">Status</th><th scope="col">Registered</th><th scope="col">Certificate</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $h): ?>
                        <tr>
                            <td><a href="<?= e(url('admin/registrations.php?event_id=' . $h['event_id'])) ?>"><?= e($h['title']) ?></a> <span class="badge badge-org"><?= e($h['acronym']) ?></span></td>
                            <td class="nowrap"><?= e(format_datetime($h['start_at'])) ?></td>
                            <td>
                                <?php if ($h['checked_in_at']): ?>
                                    <span class="badge badge-attended">Attended</span>
                                <?php else: ?>
                                    <span class="badge badge-<?= e($h['status']) ?>"><?= e(REGISTRATION_STATUSES[$h['status']]) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="nowrap"><?= e(format_datetime($h['registered_at'])) ?></td>
                            <td class="nowrap"><?= e($h['certificate_no'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
