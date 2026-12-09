<?php
require __DIR__ . '/includes/bootstrap.php';

$user = require_login();

// Tabs: all, upcoming (not started yet) or past (already started).
$show = in_array(query_string('show'), ['upcoming', 'past'], true) ? query_string('show') : '';
$showSql = ['upcoming' => ' AND ev.start_at >= NOW()', 'past' => ' AND ev.start_at < NOW()', '' => ''][$show];

$stmt = db()->prepare(
    "SELECT r.id, r.status, r.checked_in_at, r.registered_at, c.id AS certificate_id,
            (SELECT COUNT(*) FROM registrations w
             WHERE w.event_id = r.event_id AND w.status = 'waitlisted'
               AND (w.registered_at < r.registered_at OR (w.registered_at = r.registered_at AND w.id <= r.id))) AS waitlist_place,
            ev.id AS event_id, ev.title, ev.start_at, ev.end_at, ev.status AS event_status,
            v.name AS venue, o.acronym
     FROM registrations r
     JOIN events ev ON ev.id = r.event_id
     JOIN venues v ON v.id = ev.venue_id
     JOIN organizations o ON o.id = ev.organization_id
     LEFT JOIN certificates c ON c.registration_id = r.id
     WHERE r.user_id = ?" . $showSql . '
     ORDER BY ev.start_at < NOW(), CASE WHEN ev.start_at >= NOW() THEN ev.start_at END ASC, ev.start_at DESC'
);
$stmt->execute([(int) $user['id']]);
$registrations = $stmt->fetchAll();

$statusLabels = ['pending' => 'Awaiting approval', 'approved' => 'Approved', 'waitlisted' => 'Waitlisted', 'rejected' => 'Not approved', 'cancelled' => 'Cancelled'];
$showOrgBadge = active_org_count() > 1;
$tabs = ['' => 'All registrations', 'upcoming' => 'Upcoming', 'past' => 'Past events'];

/** The one-line explanation under each registration. */
$noteFor = static function (array $reg): string {
    if ($reg['event_status'] === 'cancelled') {
        return 'This event has been cancelled by the organizers.';
    }
    if ($reg['checked_in_at']) {
        return $reg['certificate_id']
            ? 'Attendance recorded. Your certificate has been issued.'
            : 'Attendance recorded. Your certificate appears here once officers issue it.';
    }
    if ($reg['status'] === 'waitlisted' && strtotime($reg['start_at']) <= time()) {
        return 'The event filled up and no slot opened for you before it started.';
    }
    return match ($reg['status']) {
        'approved'  => 'Your registration is confirmed. Have your QR ticket ready at the venue.',
        'pending'   => 'An officer will review your registration. Your ticket unlocks after approval.',
        'waitlisted' => 'The event is full. You are number ' . (int) $reg['waitlist_place'] . ' on the waitlist and move up automatically if a slot opens before the event.',
        'rejected'  => 'This registration was not approved.',
        'cancelled' => 'You cancelled this registration.',
        default     => '',
    };
};

$pageTitle = 'My registrations';
$activeNav = 'my-registrations';
require __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div class="container">
        <h1>Your campus plans,<br>all in one place</h1>
        <p class="lead"><?= e($user['full_name']) ?> &middot; <?= e($user['course_section']) ?></p>
        <ul class="chips" aria-label="Show registrations">
            <?php foreach ($tabs as $value => $label): ?>
                <li><a class="chip" href="<?= e(url('my-registrations.php' . ($value !== '' ? '?show=' . $value : ''))) ?>"<?= $show === $value ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<section class="section band" aria-label="<?= e($tabs[$show]) ?>">
    <div class="container">
        <?php if (!$registrations): ?>
            <div class="empty-state">
                <?php if ($show === ''): ?>
                    <h2>No registrations yet</h2>
                    <p>When you register for an event, it appears here with its status and ticket.</p>
                <?php else: ?>
                    <h2>Nothing here</h2>
                    <p>You have no <?= $show === 'upcoming' ? 'upcoming' : 'past' ?> registrations.</p>
                <?php endif; ?>
                <p><a class="btn btn-primary" href="<?= e(url('events.php')) ?>">Discover events</a></p>
            </div>
        <?php else: ?>
            <ul class="reg-list">
                <?php foreach ($registrations as $reg):
                    $canCancel = can_cancel_registration($reg) && $reg['event_status'] !== 'cancelled';
                    $eventVisible = in_array($reg['event_status'], ['published', 'cancelled', 'completed'], true);
                    $start = strtotime($reg['start_at']); ?>
                    <li class="reg-card">
                        <div>
                            <p class="cluster">
                                <?php if ($reg['checked_in_at']): ?>
                                    <span class="badge badge-attended">Attended</span>
                                <?php else: ?>
                                    <span class="badge badge-<?= e($reg['status']) ?>"><?= e($statusLabels[$reg['status']]) ?></span>
                                <?php endif; ?>
                                <?php if ($reg['event_status'] === 'cancelled'): ?>
                                    <span class="badge badge-cancelled">Event cancelled</span>
                                <?php endif; ?>
                                <?php if ($showOrgBadge): ?>
                                    <span class="badge badge-org"><?= e($reg['acronym']) ?></span>
                                <?php endif; ?>
                            </p>
                            <h2>
                                <?php if ($eventVisible): ?>
                                    <a href="<?= e(url('event.php?id=' . $reg['event_id'])) ?>"><?= e($reg['title']) ?></a>
                                <?php else: ?>
                                    <?= e($reg['title']) ?>
                                <?php endif; ?>
                            </h2>
                            <p class="reg-when"><?= e(date('j M Y', $start)) ?> &middot; <?= e(date('g:i A', $start)) ?> &middot; <?= e($reg['venue']) ?></p>
                            <p class="reg-note"><?= e($noteFor($reg)) ?></p>
                        </div>
                        <div class="reg-actions">
                            <?php if ($reg['certificate_id'] && $reg['checked_in_at']): ?>
                                <a class="btn btn-primary" href="<?= e(url('certificate.php?id=' . $reg['certificate_id'])) ?>">Download certificate</a>
                            <?php endif; ?>
                            <?php if ($reg['status'] === 'approved' && $reg['event_status'] !== 'cancelled' && !$reg['checked_in_at']): ?>
                                <a class="btn btn-primary" href="<?= e(url('ticket.php?id=' . $reg['id'])) ?>">Open QR ticket</a>
                            <?php elseif ($eventVisible && !$reg['certificate_id']): ?>
                                <a class="btn" href="<?= e(url('event.php?id=' . $reg['event_id'])) ?>">View event</a>
                            <?php endif; ?>
                            <?php if ($canCancel): ?>
                                <form class="inline-form" method="post" action="<?= e(url('actions/cancel-registration.php')) ?>"
                                      data-confirm="<?= $reg['status'] === 'waitlisted'
                                          ? 'Leave the waitlist for &quot;' . e($reg['title']) . '&quot;?'
                                          : 'Cancel your registration for &quot;' . e($reg['title']) . '&quot;? Your slot will be given up.' ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="registration_id" value="<?= e($reg['id']) ?>">
                                    <button class="btn btn-outline" type="submit"><?= $reg['status'] === 'waitlisted' ? 'Leave waitlist' : 'Cancel registration' ?></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
