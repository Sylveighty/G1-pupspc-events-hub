<?php
require __DIR__ . '/../includes/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect('events.php');
}
verify_csrf();

$eventId = int_param($_POST, 'event_id');
if (!is_logged_in()) {
    flash('info', 'Please log in to register for events.');
    redirect($eventId ? 'login.php?next=' . rawurlencode('event.php?id=' . $eventId) : 'login.php');
}
$user = current_user();
if ($eventId === null) {
    abort(400, 'No event was selected.');
}

$result = register_for_event((int) $user['id'], $eventId, post_string('waitlist') === '1');

if (!$result['ok']) {
    flash('error', $result['error']);
    redirect('event.php?id=' . $eventId);
}

if ($result['status'] === 'waitlisted') {
    flash('success', 'You joined the waitlist for "' . $result['title'] . '". If a slot opens before the event, you move up automatically and it shows here.');
    redirect('my-registrations.php');
}

if ($result['status'] === 'approved') {
    flash('success', 'You are registered for "' . $result['title'] . '". Here is your ticket.');
    redirect('ticket.php?id=' . $result['registration_id']);
}

flash('success', 'Your registration for "' . $result['title'] . '" was received and is waiting for approval. Your ticket appears here once an officer approves it.');
redirect('my-registrations.php');
