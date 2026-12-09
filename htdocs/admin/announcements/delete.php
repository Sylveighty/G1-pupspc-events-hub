<?php
require __DIR__ . '/../../includes/bootstrap.php';

require_admin();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect('admin/announcements/index.php');
}
verify_csrf();

$stmt = db()->prepare('SELECT id, organization_id, title FROM announcements WHERE id = ?');
$stmt->execute([int_param($_POST, 'id') ?? 0]);
$announcement = $stmt->fetch();
if (!$announcement) {
    flash('error', 'That announcement no longer exists.');
    redirect('admin/announcements/index.php');
}
if (!can_manage_announcement($announcement)) {
    abort(403, 'You can only manage announcements of your own organization.');
}

db()->prepare('DELETE FROM announcements WHERE id = ?')->execute([(int) $announcement['id']]);
flash('success', 'Announcement "' . $announcement['title'] . '" deleted.');
redirect('admin/announcements/index.php');
