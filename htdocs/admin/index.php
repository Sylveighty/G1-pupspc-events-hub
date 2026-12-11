<?php
require __DIR__ . '/../includes/bootstrap.php';

$user = require_admin();
$isSuper = $user['role'] === 'super_admin';

// Super admins see every org and may filter by one; org admins see only theirs.
$orgFilter = $isSuper ? int_param($_GET, 'org') : null;
[$scope, $scopeParams] = admin_event_scope();
if ($orgFilter !== null) {
    $scope .= ' AND ev.organization_id = ?';
    $scopeParams[] = $orgFilter;
}

$one = static function (string $sql, array $params = []): int {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
};

$stats = [];
if ($isSuper) {
    $stats['Total users'] = $one('SELECT COUNT(*) FROM users');
}
$stats['Events awaiting approval'] = $one("SELECT COUNT(*) FROM events ev WHERE $scope AND ev.status = 'pending_review'", $scopeParams);
$stats['Published events'] = $one("SELECT COUNT(*) FROM events ev WHERE $scope AND ev.status = 'published'", $scopeParams);
$stats['Upcoming events'] = $one("SELECT COUNT(*) FROM events ev WHERE $scope AND ev.status = 'published' AND ev.start_at >= NOW()", $scopeParams);
$stats['Total registrations'] = $one("SELECT COUNT(*) FROM registrations r JOIN events ev ON ev.id = r.event_id WHERE $scope", $scopeParams);
$stats['Pending registrations'] = $one("SELECT COUNT(*) FROM registrations r JOIN events ev ON ev.id = r.event_id WHERE $scope AND r.status = 'pending'", $scopeParams);

$stmt = db()->prepare(
    "SELECT ev.id, ev.title, ev.start_at, ev.capacity, ev.status, o.acronym,
            (SELECT COUNT(*) FROM registrations r WHERE r.event_id = ev.id AND r.status IN ('pending', 'approved')) AS taken
     FROM events ev JOIN organizations o ON o.id = ev.organization_id
     WHERE $scope AND ev.status IN ('published', 'pending_review', 'draft') AND ev.start_at >= NOW()
     ORDER BY ev.start_at LIMIT 5"
);
$stmt->execute($scopeParams);
$nextEvents = $stmt->fetchAll();

$stmt = db()->prepare(
    "SELECT r.status, r.registered_at, r.checked_in_at, u.full_name, u.student_no, ev.id AS event_id, ev.title
     FROM registrations r
     JOIN users u ON u.id = r.user_id
     JOIN events ev ON ev.id = r.event_id
     WHERE $scope
     ORDER BY r.registered_at DESC, r.id DESC LIMIT 10"
);
$stmt->execute($scopeParams);
$recent = $stmt->fetchAll();

// Registrations per month for the last CHART_MONTHS months (any status), oldest first.
const CHART_MONTHS = 6;
$firstMonth = new DateTimeImmutable('first day of this month 00:00');
$firstMonth = $firstMonth->modify('-' . (CHART_MONTHS - 1) . ' months');
$stmt = db()->prepare(
    "SELECT DATE_FORMAT(r.registered_at, '%Y-%m') AS month, COUNT(*) AS total
     FROM registrations r JOIN events ev ON ev.id = r.event_id
     WHERE $scope AND r.registered_at >= ?
     GROUP BY month"
);
$stmt->execute([...$scopeParams, $firstMonth->format('Y-m-d H:i:s')]);
$monthTotals = array_map('intval', $stmt->fetchAll(PDO::FETCH_KEY_PAIR));
$chart = [];
for ($i = 0; $i < CHART_MONTHS; $i++) {
    $month = $firstMonth->modify('+' . $i . ' months');
    $chart[] = ['label' => $month->format('M'), 'long' => $month->format('F Y'), 'total' => $monthTotals[$month->format('Y-m')] ?? 0];
}
$chartMax = max(1, ...array_column($chart, 'total'));

$orgChoices = $isSuper ?db()->query('SELECT id, acronym FROM organizations ORDER BY acronym')->fetchAll() : [];

$pageTitle = 'Dashboard';
$adminNav = 'dashboard';
require __DIR__ . '/../includes/admin_header.php';
?>

<p class="lead"><?= e($user['full_name']) ?> &middot; <?= $isSuper ? 'Super admins can manage every organization.' : 'Org admins manage only their assigned organizations.' ?></p>

<?php if ($isSuper && count($orgChoices) > 1): ?>
    <form class="filter-bar" method="get" action="<?= e(url('admin/index.php')) ?>">
        <div class="form-group">
            <label for="org">Organization</label>
            <select class="select" id="org" name="org">
                <option value="">All organizations</option>
                <?php foreach ($orgChoices as $o): ?>
                    <option value="<?= e($o['id']) ?>"<?= $orgFilter === (int) $o['id'] ? ' selected' : '' ?>><?= e($o['acronym']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div><button class="btn" type="submit">Show</button></div>
    </form>
<?php endif; ?>

<dl class="stats">
    <?php foreach ($stats as $label => $value): ?>
        <div class="stat">
            <dt><?= e($label) ?></dt>
            <dd><?= e(number_format($value)) ?></dd>
        </div>
    <?php endforeach; ?>
</dl>
<?php if ($stats['Events awaiting approval'] > 0 || $stats['Pending registrations'] > 0): ?>
    <p class="cluster">
        <?php if ($isSuper && $stats['Events awaiting approval'] > 0): ?>
            <a class="btn btn-primary" href="<?= e(url('admin/events/approvals.php')) ?>">Review events awaiting approval</a>
        <?php endif; ?>
        <?php if ($stats['Pending registrations'] > 0): ?>
            <a class="btn btn-primary" href="<?= e(url('admin/registrations.php')) ?>">Review pending registrations</a>
        <?php endif; ?>
    </p>
<?php endif; ?>

<section class="panel" aria-labelledby="chart-heading">
    <h2 id="chart-heading">Registrations per month</h2>
    <p class="small muted">New sign-ups in the last <?= e(CHART_MONTHS) ?> months, any status. Hover over or tab to a bar to see its number.</p>
    <ol class="bar-chart">
        <?php foreach ($chart as $i => $m):
            $isLatest = $i === count($chart) - 1; ?>
            <li class="bar-item<?= $isLatest ? ' is-latest' : '' ?>" tabindex="0">
                <span class="bar-value"><?= e(number_format($m['total'])) ?><span class="visually-hidden"> registrations in <?= e($m['long']) ?></span></span>
                <span class="bar" style="height: <?= e(round($m['total'] / $chartMax * 100, 1)) ?>%" aria-hidden="true"></span>
                <span class="bar-label" aria-hidden="true"><?= e($m['label']) ?></span>
            </li>
        <?php endforeach; ?>
    </ol>
    <details class="chart-table">
        <summary>Show as table</summary>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th scope="col">Month</th><th scope="col" class="num">Registrations</th></tr></thead>
                <tbody>
                    <?php foreach ($chart as $m): ?>
                        <tr><td><?= e($m['long']) ?></td><td class="num"><?= e(number_format($m['total'])) ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </details>
</section>

<section class="panel">
    <h2>Next 5 upcoming events</h2>
    <?php if (!$nextEvents): ?>
        <p class="muted">No upcoming events.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th scope="col">Event</th><th scope="col">Starts</th><th scope="col">Status</th><th scope="col" class="num">Registered / capacity</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($nextEvents as $ev): ?>
                        <tr>
                            <td><a href="<?= e(url('admin/registrations.php?event_id=' . $ev['id'])) ?>"><?= e($ev['title']) ?></a> <span class="badge badge-org"><?= e($ev['acronym']) ?></span></td>
                            <td class="nowrap"><?= e(format_datetime($ev['start_at'])) ?></td>
                            <td><span class="badge badge-<?= e($ev['status']) ?>"><?= e(EVENT_STATUSES[$ev['status']]) ?></span></td>
                            <td class="num"><?= e($ev['taken']) ?> / <?= e($ev['capacity']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Recent registrations</h2>
    <?php if (!$recent): ?>
        <p class="muted">No registrations yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th scope="col">Attendee</th><th scope="col">Event</th><th scope="col">Status</th><th scope="col">Registered</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($recent as $r): ?>
                        <tr>
                            <td><?= e($r['full_name']) ?><br><span class="small muted"><?= e($r['student_no']) ?></span></td>
                            <td><a href="<?= e(url('admin/registrations.php?event_id=' . $r['event_id'])) ?>"><?= e($r['title']) ?></a></td>
                            <td>
                                <?php if ($r['checked_in_at']): ?>
                                    <span class="badge badge-attended">Attended</span>
                                <?php else: ?>
                                    <span class="badge badge-<?= e($r['status']) ?>"><?= e(REGISTRATION_STATUSES[$r['status']]) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="nowrap"><?= e(format_datetime($r['registered_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
