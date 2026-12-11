<?php
require __DIR__ . '/../includes/bootstrap.php';

require_admin();
$event = admin_event_from_request();
$canCheckIn = $event && in_array($event['status'], ['published', 'completed'], true);

if ($event && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    $result = $canCheckIn
        ? check_in_ticket((int) $event['id'], post_string('ticket_code'))
        : ['ok' => false, 'error' => 'Check-in is only open for published or completed events.'];
    $message = $result['ok']
        ? 'Checked in: ' . $result['name'] . ' (' . $result['student_no'] . ').'
        : $result['error'];
    if (wants_json()) {
        // The scanner page updates its result banner, counter and list in place.
        $counts = event_registration_counts((int) $event['id']);
        json_response([
            'ok'         => $result['ok'],
            'message'    => $message,
            'name'       => $result['name'] ?? null,
            'student_no' => $result['student_no'] ?? null,
            'time'       => date('g:i A'),
            'checked_in' => (int) $counts['checked_in'],
            'approved'   => (int) $counts['approved'],
        ], $result['ok'] ? 200 : 422);
    }
    flash($result['ok'] ? 'success' : 'error', $message);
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

<p><a class="btn btn-sm" href="<?= e(url('admin/checkin.php')) ?>">All events</a></p>

<div class="panel">
    <div class="panel-head">
        <div>
            <h2><?= e($event['title']) ?></h2>
            <p class="muted small"><?= e(date('j F Y, g:i A', strtotime($event['start_at']))) ?> &middot; <?= e($event['acronym']) ?></p>
        </div>
        <p class="checkin-count">
            <strong data-checkin-count><?= e($counts['checked_in']) ?></strong> / <?= e($counts['approved']) ?> approved checked in
        </p>
    </div>
</div>

<?php if (!$canCheckIn): ?>
    <div class="alert alert-error">Check-in is closed because this event is <?= e($event['status']) ?>.</div>
<?php else: ?>
    <div class="checkin-grid">
        <div class="checkin-result js-only" data-checkin-result role="status" aria-live="assertive" hidden></div>
        <section class="scanner js-only" aria-labelledby="scan-heading">
            <h2 id="scan-heading">Ready to scan</h2>
            <p>Start the camera and point it at an approved attendee's QR ticket.</p>
            <div id="qr-reader" class="qr-reader" data-scan-target="ticket_code"></div>
            <p class="cluster">
                <button class="btn btn-primary" type="button" data-scanner-start>Start camera</button>
                <button class="btn" type="button" data-scanner-stop hidden>Stop camera</button>
            </p>
            <p class="small muted" data-scanner-status></p>
        </section>

        <section class="panel" aria-labelledby="manual-heading">
            <h2 id="manual-heading">Camera not available?</h2>
            <p class="muted">Enter the ticket code printed below the QR.</p>
            <form method="post" action="<?= e(url('admin/checkin.php?event_id=' . $event['id'])) ?>" id="checkin-form" data-ajax="checkin">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="ticket_code">Ticket code</label>
                    <input class="input mono" id="ticket_code" name="ticket_code" type="text" required maxlength="20"
                           autocomplete="off" autocapitalize="characters" spellcheck="false" autofocus>
                </div>
                <button class="btn btn-primary" type="submit">Check in attendee</button>
            </form>
        </section>
    </div>
<?php endif; ?>

<section class="panel">
    <h2>Latest check-ins</h2>
    <p class="muted" data-checkin-empty<?= $recent ? ' hidden' : '' ?>>Nobody has checked in yet.</p>
    <ul class="checkin-recent" data-checkin-recent<?= $recent ? '' : ' hidden' ?>>
        <?php foreach ($recent as $c): ?>
            <li><?= e($c['full_name']) ?> (<?= e($c['student_no']) ?>), <?= e(date('g:i A', strtotime($c['checked_in_at']))) ?></li>
        <?php endforeach; ?>
    </ul>
</section>

<script src="<?= e(url('assets/vendor/html5-qrcode/html5-qrcode.min.js')) ?>" defer></script>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
