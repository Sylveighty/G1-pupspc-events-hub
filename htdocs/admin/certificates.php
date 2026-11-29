<?php
require __DIR__ . '/../includes/bootstrap.php';

require_admin();

// Admin download of any certificate in the admin's organizations.
if (isset($_GET['download'])) {
    $cert = find_certificate(int_param($_GET, 'download') ?? 0, null);
    if (!$cert) {
        abort(404, 'That certificate does not exist.');
    }
    if (!can_manage_org((int) $cert['organization_id'])) {
        abort(403, 'You can only manage certificates of your own organization.');
    }
    output_certificate_pdf($cert);
}

$event = admin_event_from_request();

if ($event && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    if ($event['status'] !== 'completed') {
        flash('error', 'Certificates can only be issued for completed events. Set the event status to Completed first.');
    } else {
        $issued = issue_certificates((int) $event['id']);
        flash($issued > 0 ? 'success' : 'info', $issued > 0
            ? 'Issued ' . $issued . ' certificate' . ($issued === 1 ? '' : 's') . '.'
            : 'Every checked-in attendee already has a certificate.');
    }
    redirect('admin/certificates.php?event_id=' . $event['id']);
}

$pageTitle = $event ? 'Certificates: ' . $event['title'] : 'Certificates';
$adminNav = 'certificates';

if (!$event) {
    $pickerEvents = admin_event_choices(['completed', 'published']);
    $pickerTarget = 'admin/certificates.php';
    require __DIR__ . '/../includes/admin_header.php';
    require APP_ROOT . '/includes/admin/event_picker.php';
    require __DIR__ . '/../includes/admin_footer.php';
    exit;
}

$stmt = db()->prepare(
    'SELECT c.id, c.certificate_no, c.issued_at, u.full_name, u.student_no
     FROM certificates c
     JOIN registrations r ON r.id = c.registration_id
     JOIN users u ON u.id = r.user_id
     WHERE r.event_id = ?
     ORDER BY c.certificate_no'
);
$stmt->execute([(int) $event['id']]);
$certificates = $stmt->fetchAll();

$stmt = db()->prepare(
    "SELECT COUNT(*) FROM registrations r LEFT JOIN certificates c ON c.registration_id = r.id
     WHERE r.event_id = ? AND r.status = 'approved' AND r.checked_in_at IS NOT NULL AND c.id IS NULL"
);
$stmt->execute([(int) $event['id']]);
$waiting = (int) $stmt->fetchColumn();

require __DIR__ . '/../includes/admin_header.php';
?>

<p><a href="<?= e(url('admin/certificates.php')) ?>">&larr; All events</a></p>

<p>
    <span class="badge badge-<?= e($event['status']) ?>"><?= e(EVENT_STATUSES[$event['status']]) ?></span>
    <?= e(count($certificates)) ?> issued, <?= e($waiting) ?> checked-in attendee<?= $waiting === 1 ? '' : 's' ?> without a certificate.
</p>

<?php if ($event['status'] !== 'completed'): ?>
    <p class="muted">Certificates can be issued once the event's status is Completed. Change it on the <a href="<?= e(url('admin/events/edit.php?id=' . $event['id'])) ?>">event's edit page</a>.</p>
<?php elseif ($waiting > 0): ?>
    <form method="post" action="<?= e(url('admin/certificates.php?event_id=' . $event['id'])) ?>"
          data-confirm="Issue <?= e($waiting) ?> certificate<?= $waiting === 1 ? '' : 's' ?> for checked-in attendees?">
        <?= csrf_field() ?>
        <button class="btn btn-primary" type="submit">Issue certificates</button>
    </form>
<?php endif; ?>

<?php if (!$certificates): ?>
    <div class="empty-state"><h2>No certificates issued yet</h2></div>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">Certificate number</th>
                    <th scope="col">Attendee</th>
                    <th scope="col">Student number</th>
                    <th scope="col">Issued</th>
                    <th scope="col" class="actions">PDF</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($certificates as $c): ?>
                    <tr>
                        <td class="nowrap"><?= e($c['certificate_no']) ?></td>
                        <td><?= e($c['full_name']) ?></td>
                        <td class="nowrap"><?= e($c['student_no']) ?></td>
                        <td class="nowrap"><?= e(format_datetime($c['issued_at'])) ?></td>
                        <td class="actions"><a class="btn btn-sm" href="<?= e(url('admin/certificates.php?download=' . $c['id'])) ?>">Download</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
