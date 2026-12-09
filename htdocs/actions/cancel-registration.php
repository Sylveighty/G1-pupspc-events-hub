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
        : 'Only pending, approved or waitlisted registrations can be cancelled.');
    redirect('my-registrations.php');
}

// Lock the event row so the freed slot goes to the waitlist in the same step.
$pdo = db();
$pdo->beginTransaction();
try {
    $pdo->prepare('SELECT id FROM events WHERE id = ? FOR UPDATE')->execute([(int) $registration['event_id']]);
    // The status condition guards against a double submit or an admin change in between.
    $stmt = $pdo->prepare(
        "UPDATE registrations SET status = 'cancelled'
         WHERE id = ? AND user_id = ? AND status IN ('pending', 'approved', 'waitlisted') AND checked_in_at IS NULL"
    );
    $stmt->execute([(int) $registration['id'], (int) $user['id']]);
    $cancelled = $stmt->rowCount() === 1;
    if ($cancelled && $registration['status'] !== 'waitlisted') {
        promote_waitlist($pdo, (int) $registration['event_id']);
    }
    $pdo->commit();
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $ex;
}

if (!$cancelled) {
    flash('success', 'This registration was already cancelled.');
} elseif ($registration['status'] === 'waitlisted') {
    flash('success', 'You left the waitlist for "' . $registration['title'] . '".');
} else {
    flash('success', 'Your registration for "' . $registration['title'] . '" has been cancelled.');
}
redirect('my-registrations.php');
