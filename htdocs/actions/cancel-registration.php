<?php
require __DIR__ . '/../includes/bootstrap.php';

$user = require_login();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect('my-registrations.php');
}
verify_csrf();

$id = int_param($_POST, 'registration_id') ?? 0;
$registration = find_own_registration($id, (int) $user['id']);
if (!$registration) {
    if (registration_exists($id)) {
        abort(403, 'You can only cancel your own registrations.');
    }
    flash('error', 'That registration no longer exists.');
    redirect('my-registrations.php');
}

if (!can_cancel_registration($registration)) {
    flash('error', strtotime($registration['start_at']) <= time()
        ? 'This event has already started, so the registration can no longer be cancelled.'
        : 'Only pending or approved registrations can be cancelled.');
    redirect('my-registrations.php');
}

// The status condition guards against a double submit or an admin change in between.
$stmt = db()->prepare(
    "UPDATE registrations SET status = 'cancelled'
     WHERE id = ? AND user_id = ? AND status IN ('pending', 'approved') AND checked_in_at IS NULL"
);
$stmt->execute([(int) $registration['id'], (int) $user['id']]);

flash('success', $stmt->rowCount() === 1
    ? 'Your registration for "' . $registration['title'] . '" has been cancelled.'
    : 'This registration was already cancelled.');
redirect('my-registrations.php');
