<?php
require __DIR__ . '/includes/bootstrap.php';

$user = require_login();

$stmt = db()->prepare(
    'SELECT r.id, r.status, r.checked_in_at, r.registered_at, c.id AS certificate_id,
            ev.id AS event_id, ev.title, ev.start_at, ev.end_at, ev.status AS event_status,
            v.name AS venue, o.acronym
     FROM registrations r
     JOIN events ev ON ev.id = r.event_id
     JOIN venues v ON v.id = ev.venue_id
     JOIN organizations o ON o.id = ev.organization_id
     LEFT JOIN certificates c ON c.registration_id = r.id
     WHERE r.user_id = ?
     ORDER BY ev.start_at < NOW(), CASE WHEN ev.start_at >= NOW() THEN ev.start_at END ASC, ev.start_at DESC'
);
$stmt->execute([(int) $user['id']]);
$registrations = $stmt->fetchAll();

$statusLabels = ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'];
$showOrgBadge = active_org_count() > 1;

$pageTitle = 'My Registrations';
$activeNav = 'my-registrations';
require __DIR__ . '/includes/header.php';
?>

<h1>My Registrations</h1>

<?php if (!$registrations): ?>
    <div class="empty-state">
        <p>No registrations yet. When you register for an event, it appears here with its status and ticket.</p>
        <p><a class="btn btn-primary" href="<?= e(url('events.php')) ?>">Browse events</a></p>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">Event</th>
                    <th scope="col">Date</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($registrations as $reg):
                    $canCancel = can_cancel_registration($reg) && $reg['event_status'] !== 'cancelled';
                    $eventVisible = in_array($reg['event_status'], ['published', 'cancelled', 'completed'], true); ?>
                    <tr>
                        <td>
                            <?php if ($showOrgBadge): ?><span class="badge badge-org"><?= e($reg['acronym']) ?></span><?php endif; ?>
                            <?php if ($eventVisible): ?>
                                <a href="<?= e(url('event.php?id=' . $reg['event_id'])) ?>"><?= e($reg['title']) ?></a>
                            <?php else: ?>
                                <?= e($reg['title']) ?>
                            <?php endif; ?>
                            <br><span class="small muted"><?= e($reg['venue']) ?></span>
                        </td>
                        <td class="nowrap"><?= e(format_datetime($reg['start_at'])) ?></td>
                        <td>
                            <?php if ($reg['checked_in_at']): ?>
                                <span class="badge badge-attended">Attended</span>
                            <?php else: ?>
                                <span class="badge badge-<?= e($reg['status']) ?>"><?= e($statusLabels[$reg['status']]) ?></span>
                            <?php endif; ?>
                            <?php if ($reg['event_status'] === 'cancelled'): ?>
                                <span class="badge badge-cancelled">Event cancelled</span>
                            <?php endif; ?>
                        </td>
                        <td class="actions">
                            <?php if ($reg['certificate_id'] && $reg['checked_in_at']): ?>
                                <a class="btn btn-sm btn-primary" href="<?= e(url('certificate.php?id=' . $reg['certificate_id'])) ?>">Download certificate</a>
                            <?php endif; ?>
                            <?php if ($reg['status'] === 'approved' && $reg['event_status'] !== 'cancelled'): ?>
                                <a class="btn btn-sm" href="<?= e(url('ticket.php?id=' . $reg['id'])) ?>">View ticket</a>
                            <?php endif; ?>
                            <?php if ($canCancel): ?>
                                <form class="inline-form" method="post" action="<?= e(url('actions/cancel-registration.php')) ?>"
                                      data-confirm="Cancel your registration for &quot;<?= e($reg['title']) ?>&quot;? Your slot will be given up.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="registration_id" value="<?= e($reg['id']) ?>">
                                    <button class="btn btn-sm" type="submit">Cancel registration</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
