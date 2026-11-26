<?php
require __DIR__ . '/../../includes/bootstrap.php';

require_super_admin();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect('admin/venues/index.php');
}
verify_csrf();

$stmt = db()->prepare('SELECT id, name FROM venues WHERE id = ?');
$stmt->execute([int_param($_POST, 'id') ?? 0]);
$venue = $stmt->fetch();
if (!$venue) {
    flash('error', 'That venue no longer exists.');
    redirect('admin/venues/index.php');
}

$stmt = db()->prepare('SELECT COUNT(*) FROM events WHERE venue_id = ?');
$stmt->execute([(int) $venue['id']]);
$used = (int) $stmt->fetchColumn();
if ($used > 0) {
    flash('error', 'Cannot delete "' . $venue['name'] . '" because ' . $used . ' event' . ($used === 1 ? ' uses' : 's use') . ' it. Move those events to another venue first.');
    redirect('admin/venues/index.php');
}

db()->prepare('DELETE FROM venues WHERE id = ?')->execute([(int) $venue['id']]);
flash('success', 'Venue "' . $venue['name'] . '" deleted.');
redirect('admin/venues/index.php');
