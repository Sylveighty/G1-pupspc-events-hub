<?php
require __DIR__ . '/../../includes/bootstrap.php';

require_super_admin();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect('admin/organizations/index.php');
}
verify_csrf();

$stmt = db()->prepare('SELECT id, acronym, logo_path, is_active FROM organizations WHERE id = ?');
$stmt->execute([int_param($_POST, 'id') ?? 0]);
$org = $stmt->fetch();
if (!$org) {
    flash('error', 'That organization no longer exists.');
    redirect('admin/organizations/index.php');
}

$stmt = db()->prepare('SELECT COUNT(*) FROM events WHERE organization_id = ?');
$stmt->execute([(int) $org['id']]);
$used = (int) $stmt->fetchColumn();
if ($used > 0) {
    flash('error', 'Cannot delete ' . $org['acronym'] . ' because it has ' . $used . ' event' . ($used === 1 ? '' : 's') . '. Deactivate it instead to hide it from the public site.');
    redirect('admin/organizations/index.php');
}

if ((int) $org['is_active'] === 1) {
    $count = (int) db()->query('SELECT COUNT(*) FROM organizations WHERE is_active = 1')->fetchColumn();
    if ($count <= 1) {
        flash('error', 'Cannot delete ' . $org['acronym'] . ' because it is the only active organization.');
        redirect('admin/organizations/index.php');
    }
}

db()->prepare('DELETE FROM organizations WHERE id = ?')->execute([(int) $org['id']]);
delete_uploaded_file($org['logo_path']);
flash('success', 'Organization ' . $org['acronym'] . ' deleted.');
redirect('admin/organizations/index.php');
