<?php
require __DIR__ . '/../../includes/bootstrap.php';

$actor = require_super_admin();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect('admin/users/index.php');
}
verify_csrf();
$target = admin_user_from_request($_POST);

if ((int) $target['id'] === (int) $actor['id']) {
    flash('error', 'Use Change password on your profile to change your own password.');
    redirect('admin/users/view.php?id=' . $target['id']);
}

// No email is sent (Section 2.2): the password is shown once on the next page.
$password = temporary_password();
db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
    ->execute([password_hash($password, PASSWORD_DEFAULT), (int) $target['id']]);
// A student locked out by failed attempts can use the new password right away.
login_throttle_clear_user((int) $target['id']);
$_SESSION['_temp_password'] = ['user_id' => (int) $target['id'], 'password' => $password];

redirect('admin/users/view.php?id=' . $target['id']);
