<?php
require __DIR__ . '/../../includes/bootstrap.php';

$actor = require_super_admin();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect('admin/users/index.php');
}
verify_csrf();
$target = admin_user_from_request($_POST);

if ($problem = user_lockout_problem($target, $actor, $target['role'], (int) $target['is_active'], true)) {
    flash('error', $problem);
    redirect('admin/users/view.php?id=' . $target['id']);
}

// Registrations, certificates and org assignments are removed by ON DELETE CASCADE;
// events they created keep existing with created_by set to NULL.
db()->prepare('DELETE FROM users WHERE id = ?')->execute([(int) $target['id']]);
flash('success', 'Deleted the account of ' . $target['full_name'] . '.');
redirect('admin/users/index.php');
