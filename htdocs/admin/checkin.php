<?php
require __DIR__ . '/../includes/bootstrap.php';

require_admin();
$event = admin_event_from_request();
$canCheckIn = $event && in_array($event['status'], ['published', 'completed'], true);

if ($event && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    if (!$canCheckIn) {
        flash('error', 'Check-in is only open for published or completed events.');
    } else {
        $result = check_in_ticket((int) $event['id'], post_string('ticket_code'));
        $result['ok']
            ? flash('success', 'Checked in: ' . $result['name'] . ' (' . $result['student_no'] . ').')
            : flash('error', $result['error']);
    }
    redirect('admin/checkin.php?event_id=' . $event['id']);
}

$pageTitle = $event ? 'Check-in: ' . $event['title'] : 'Check-in';
$adminNav = 'checkin';

if (!$event) {
    $pickerEvents = admin_event_choices(['published', 'completed']);
    $pickerTarget = 'admin/checkin.php';
    require __DIR__ . '/../includes/admin_header.php';
    require APP_ROOT . '/includes/admin/event_picker.php';
    require __DIR__ . '/../includes/admin_footer.php';
    exit;
}

$counts = event_registration_counts((int) $event['id']);
$stmt = db()->prepare(
    'SELECT u.full_name, u.student_no, r.checked_in_at
     FROM registrations r JOIN users u ON u.id = r.user_id
     WHERE r.event_id = ? AND r.checked_in_at IS NOT NULL
     ORDER BY r.checked_in_at DESC LIMIT 10'
);
$stmt->execute([(int) $event['id']]);
$recent = $stmt->fetchAll();

require __DIR__ . '/../includes/admin_header.php';
?>

<p><a href="<?= e(url('admin/checkin.php')) ?>">&larr; All events</a></p>

<p aria-live="polite">
    Checked in: <strong><?= e($counts['checked_in']) ?></strong> / <?= e($counts['approved']) ?> approved
</p>

<?php if (!$canCheckIn): ?>
    <div class="alert alert-error">Check-in is closed because this event is <?= e($event['status']) ?>.</div>
<?php else: ?>
    <section aria-labelledby="scan-heading">
        <h3 id="scan-heading">Scan a ticket</h3>
        <div id="qr-reader" class="qr-reader js-only" data-scan-target="ticket_code"></div>
        <p class="js-only">
            <button class="btn" type="button" data-scanner-start>Start camera</button>
            <button class="btn" type="button" data-scanner-stop hidden>Stop camera</button>
        </p>
        <p class="small muted" data-scanner-status></p>

        <h3>Or type the ticket code</h3>
        <form method="post" action="<?= e(url('admin/checkin.php?event_id=' . $event['id'])) ?>" id="checkin-form">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="ticket_code">Ticket code</label>
                <input class="input" id="ticket_code" name="ticket_code" type="text" required maxlength="20"
                       autocomplete="off" autocapitalize="characters" spellcheck="false" autofocus>
            </div>
            <button class="btn btn-primary" type="submit">Check in</button>
        </form>
    </section>
<?php endif; ?>

<section>
    <h3>Latest check-ins</h3>
    <?php if (!$recent): ?>
        <p class="muted">Nobody has checked in yet.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($recent as $c): ?>
                <li><?= e($c['full_name']) ?> (<?= e($c['student_no']) ?>), <?= e(date('g:i A', strtotime($c['checked_in_at']))) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<script src="<?= e(url('assets/vendor/html5-qrcode/html5-qrcode.min.js')) ?>" defer></script>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
