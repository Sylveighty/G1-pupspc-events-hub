<?php
require __DIR__ . '/../../includes/bootstrap.php';

require_admin();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect('admin/events/index.php');
}
verify_csrf();

$stmt = db()->prepare('SELECT id, organization_id, title, banner_path, banner_card_path FROM events WHERE id = ?');
$stmt->execute([int_param($_POST, 'id') ?? 0]);
$event = $stmt->fetch();
if (!$event) {
    flash('error', 'That event no longer exists.');
    redirect('admin/events/index.php');
}
if (!can_manage_org((int) $event['organization_id'])) {
    abort(403, 'You can only manage events of your own organization.');
}

// Registrations are attendance records, so an event that has any is never hard-deleted.
$stmt = db()->prepare('SELECT COUNT(*) FROM registrations WHERE event_id = ?');
$stmt->execute([(int) $event['id']]);
$count = (int) $stmt->fetchColumn();
if ($count > 0) {
    flash('error', 'Cannot delete "' . $event['title'] . '" because it has ' . $count . ' registration' . ($count === 1 ? '' : 's') . '. Edit the event and set its status to Cancelled instead.');
    redirect('admin/events/index.php');
}

db()->prepare('DELETE FROM events WHERE id = ?')->execute([(int) $event['id']]);
delete_uploaded_file($event['banner_path']);
delete_uploaded_file($event['banner_card_path']);
flash('success', 'Event "' . $event['title'] . '" deleted.');
redirect('admin/events/index.php');
