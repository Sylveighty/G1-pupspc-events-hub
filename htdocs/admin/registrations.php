<?php
require __DIR__ . '/../includes/bootstrap.php';

require_admin();
$event = admin_event_from_request();

const ADMIN_REGISTRATIONS_PER_PAGE = 25;

if ($event && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    $result = admin_update_registration(
        (int) $event['id'],
        int_param($_POST, 'registration_id') ?? 0,
        post_string('action')
    );
    if (wants_json()) {
        json_response($result, $result['ok'] ? 200 : 422);
    }
    flash($result['ok'] ? 'success' : 'error', $result['message']);
    // Return to the same filtered page.
    $back = post_string('return_query');
    redirect('admin/registrations.php?' . (preg_match('/^[A-Za-z0-9_=&%.+-]*$/', $back) ? $back : 'event_id=' . $event['id']));
}

$pageTitle = $event ? 'Registrations: ' . $event['title'] : 'Registrations';
$adminNav = 'registrations';

if (!$event) {
    $pickerEvents = admin_event_choices();
    $pickerTarget = 'admin/registrations.php';
    require __DIR__ . '/../includes/admin_header.php';
    require APP_ROOT . '/includes/admin/event_picker.php';
    require __DIR__ . '/../includes/admin_footer.php';
    exit;
}

// Filters
$q = mb_substr(query_string('q'), 0, 100);
$statusFilter = query_string('status');
$where = ['r.event_id = ?'];
$params = [(int) $event['id']];
if (isset(REGISTRATION_STATUSES[$statusFilter])) {
    $where[] = 'r.status = ?';
    $params[] = $statusFilter;
} elseif ($statusFilter === 'attended') {
    $where[] = 'r.checked_in_at IS NOT NULL';
} else {
    $statusFilter = '';
}
if ($q !== '') {
    $where[] = '(u.full_name LIKE ? OR u.student_no LIKE ?)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    array_push($params, $like, $like);
}
$whereSql = implode(' AND ', $where);

$stmt = db()->prepare("SELECT COUNT(*) FROM registrations r JOIN users u ON u.id = r.user_id WHERE $whereSql");
$stmt->execute($params);
$pager = paginate((int) $stmt->fetchColumn(), ADMIN_REGISTRATIONS_PER_PAGE);

$stmt = db()->prepare(
    "SELECT r.id, r.status, r.registered_at, r.checked_in_at, u.full_name, u.student_no, u.course_section
     FROM registrations r JOIN users u ON u.id = r.user_id
     WHERE $whereSql
     ORDER BY r.registered_at DESC, r.id DESC
     LIMIT " . ADMIN_REGISTRATIONS_PER_PAGE . ' OFFSET ' . (int) $pager['offset']
);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$counts = event_registration_counts((int) $event['id']);
$returnQuery = http_build_query(array_filter([
    'event_id' => $event['id'], 'q' => $q, 'status' => $statusFilter, 'page' => $pager['page'] > 1 ? $pager['page'] : null,
]));

require __DIR__ . '/../includes/admin_header.php';
?>

<p><a href="<?= e(url('admin/registrations.php')) ?>">&larr; All events</a></p>

<section id="registration-summary" data-live-region>
    <p>
        <span class="badge badge-<?= e($event['status']) ?>"><?= e(EVENT_STATUSES[$event['status']]) ?></span>
        <?= e(format_datetime($event['start_at'])) ?>.
        Capacity <?= e($event['capacity']) ?>:
        <?= e($counts['approved']) ?> approved, <?= e($counts['pending']) ?> pending,
        <?= e($counts['checked_in']) ?> checked in<?= $counts['waitlisted'] > 0 ? ', ' . e($counts['waitlisted']) . ' on the waitlist' : '' ?>.
    </p>
    <p class="cluster">
        <a class="btn" href="<?= e(url('admin/export.php?event_id=' . $event['id'])) ?>">Export CSV</a>
        <a class="btn" href="<?= e(url('admin/checkin.php?event_id=' . $event['id'])) ?>">Check-in</a>
        <a class="btn" href="<?= e(url('admin/certificates.php?event_id=' . $event['id'])) ?>">Certificates</a>
    </p>
</section>

<form class="filter-bar" method="get" action="<?= e(url('admin/registrations.php')) ?>" data-live-filter>
    <input type="hidden" name="event_id" value="<?= e($event['id']) ?>">
    <div class="form-group">
        <label for="q">Search</label>
        <input class="input" id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="Name or student number" maxlength="100">
    </div>
    <div class="form-group">
        <label for="status">Status</label>
        <select class="select" id="status" name="status">
            <option value="">All</option>
            <?php foreach (REGISTRATION_STATUSES + ['attended' => 'Attended'] as $value => $label): ?>
                <option value="<?= e($value) ?>"<?= $statusFilter === $value ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <button class="btn btn-primary" type="submit">Filter</button>
    </div>
</form>

<div id="results" data-live-region>
<?php if (!$rows): ?>
    <div class="empty-state">
        <h2><?= $q !== '' || $statusFilter !== '' ? 'No registrations match' : 'No registrations yet' ?></h2>
    </div>
<?php else: ?>
    <p class="muted"><?= e(pagination_summary($pager, 'registrations')) ?></p>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">Attendee</th>
                    <th scope="col">Student number</th>
                    <th scope="col">Course and section</th>
                    <th scope="col">Status</th>
                    <th scope="col">Registered</th>
                    <th scope="col">Checked in</th>
                    <th scope="col" class="actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r):
                    $active = in_array($r['status'], ['pending', 'approved', 'waitlisted'], true);
                    $actions = [];
                    if ($r['status'] !== 'approved') { $actions['approve'] = 'Approve'; }
                    if ($active && !$r['checked_in_at']) {
                        $actions['reject'] = 'Reject';
                        $actions['cancel'] = $r['status'] === 'waitlisted' ? 'Remove from waitlist' : 'Cancel';
                    } ?>
                    <tr>
                        <td><?= e($r['full_name']) ?></td>
                        <td class="nowrap"><?= e($r['student_no']) ?></td>
                        <td><?= e($r['course_section']) ?></td>
                        <td><span class="badge badge-<?= e($r['status']) ?>"><?= e(REGISTRATION_STATUSES[$r['status']]) ?></span></td>
                        <td class="nowrap"><?= e(format_datetime($r['registered_at'])) ?></td>
                        <td class="nowrap"><?= $r['checked_in_at'] ? e(format_datetime($r['checked_in_at'])) : '<span class="muted">No</span>' ?></td>
                        <td class="actions">
                            <form class="inline-form" method="post" action="<?= e(url('admin/registrations.php?event_id=' . $event['id'])) ?>" data-ajax>
                                <?= csrf_field() ?>
                                <input type="hidden" name="registration_id" value="<?= e($r['id']) ?>">
                                <input type="hidden" name="return_query" value="<?= e($returnQuery) ?>">
                                <?php foreach ($actions as $value => $label): ?>
                                    <button class="btn btn-sm" type="submit" name="action" value="<?= e($value) ?>"><?= e($label) ?></button>
                                <?php endforeach; ?>
                            </form>
                            <form class="inline-form" method="post" action="<?= e(url('admin/registrations.php?event_id=' . $event['id'])) ?>" data-ajax
                                  data-confirm="Delete the registration of <?= e($r['full_name']) ?>? Its check-in and certificate are removed too.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="registration_id" value="<?= e($r['id']) ?>">
                                <input type="hidden" name="return_query" value="<?= e($returnQuery) ?>">
                                <button class="btn btn-sm btn-danger" type="submit" name="action" value="delete">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= pagination_links($pager) ?>
<?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
