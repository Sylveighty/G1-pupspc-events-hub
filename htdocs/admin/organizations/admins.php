<?php
require __DIR__ . '/../../includes/bootstrap.php';

require_super_admin();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect('admin/organizations/index.php');
}
verify_csrf();

$stmt = db()->prepare('SELECT id, acronym FROM organizations WHERE id = ?');
$stmt->execute([int_param($_POST, 'organization_id') ?? 0]);
$org = $stmt->fetch();
if (!$org) {
    abort(404, 'That organization does not exist.');
}
$back = 'admin/organizations/edit.php?id=' . $org['id'] . '#org-admins';
$pdo = db();

if (post_string('action') === 'assign') {
    $user = find_user_for_login(post_string('identifier'));
    if (!$user) {
        flash('error', 'No account has that email or student number.');
        redirect($back);
    }
    if ($user['role'] === 'super_admin') {
        flash('error', $user['full_name'] . ' is a super admin and already manages every organization.');
        redirect($back);
    }
    $stmt = $pdo->prepare('SELECT 1 FROM org_admins WHERE user_id = ? AND organization_id = ?');
    $stmt->execute([(int) $user['id'], (int) $org['id']]);
    if ($stmt->fetchColumn()) {
        flash('info', $user['full_name'] . ' is already an admin of ' . $org['acronym'] . '.');
        redirect($back);
    }

    $pdo->beginTransaction();
    $pdo->prepare('INSERT INTO org_admins (user_id, organization_id) VALUES (?, ?)')->execute([(int) $user['id'], (int) $org['id']]);
    $pdo->prepare("UPDATE users SET role = 'org_admin' WHERE id = ?")->execute([(int) $user['id']]);
    $pdo->commit();

    flash('success', $user['full_name'] . ' is now an admin of ' . $org['acronym'] . '.'
        . ((int) $user['is_active'] === 1 ? '' : ' Note: this account is deactivated and cannot log in until it is reactivated.'));
    redirect($back);
}

if (post_string('action') === 'remove') {
    $userId = int_param($_POST, 'user_id') ?? 0;
    $stmt = $pdo->prepare('SELECT u.id, u.full_name, u.role FROM org_admins oa JOIN users u ON u.id = oa.user_id WHERE oa.user_id = ? AND oa.organization_id = ?');
    $stmt->execute([$userId, (int) $org['id']]);
    $user = $stmt->fetch();
    if (!$user) {
        flash('error', 'That user is not an admin of ' . $org['acronym'] . '.');
        redirect($back);
    }

    $pdo->beginTransaction();
    $pdo->prepare('DELETE FROM org_admins WHERE user_id = ? AND organization_id = ?')->execute([$userId, (int) $org['id']]);
    // An org admin left without any organization goes back to being a student.
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM org_admins WHERE user_id = ?');
    $stmt->execute([$userId]);
    $demoted = (int) $stmt->fetchColumn() === 0 && $user['role'] === 'org_admin';
    if ($demoted) {
        $pdo->prepare("UPDATE users SET role = 'student' WHERE id = ?")->execute([$userId]);
    }
    $pdo->commit();

    flash('success', 'Removed ' . $user['full_name'] . ' as an admin of ' . $org['acronym'] . '.'
        . ($demoted ? ' They manage no other organization, so their account is now a student account.' : ''));
    redirect($back);
}

abort(400, 'Unknown action.');
