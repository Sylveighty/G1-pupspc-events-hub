<?php
require __DIR__ . '/../../includes/bootstrap.php';

require_admin();

const EVENTS_PER_PAGE = 10;

$q = query_string('q');
$orgFilter = int_param($_GET, 'org');
$categoryFilter = int_param($_GET, 'category');
$statusFilter = query_string('status');
if (!isset(EVENT_STATUSES[$statusFilter])) {
    $statusFilter = '';
}

// Filters are built from fixed SQL pieces; every value is a bound parameter.
$where = [];
$params = [];

$scope = admin_org_ids();
if ($scope !== null) {
    if (!$scope) {
        $where[] = '1 = 0';
    } else {
        $where[] = 'ev.organization_id IN (' . implode(',', array_fill(0, count($scope), '?')) . ')';
        array_push($params, ...$scope);
    }
}
if ($q !== '') {
    $where[] = '(ev.title LIKE ? OR ev.description LIKE ?)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    array_push($params, $like, $like);
}
if ($orgFilter !== null) {
    $where[] = 'ev.organization_id = ?';
    $params[] = $orgFilter;
}
if ($categoryFilter !== null) {
    $where[] = 'ev.category_id = ?';
    $params[] = $categoryFilter;
}
if ($statusFilter !== '') {
    $where[] = 'ev.status = ?';
    $params[] = $statusFilter;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = db()->prepare("SELECT COUNT(*) FROM events ev $whereSql");
$stmt->execute($params);
$pager = paginate((int) $stmt->fetchColumn(), EVENTS_PER_PAGE);

$stmt = db()->prepare(
    "SELECT ev.id, ev.title, ev.start_at, ev.capacity, ev.status, ev.registration_deadline, ev.review_note,
            o.acronym, o.is_active AS org_active, c.name AS category, v.name AS venue,
            (SELECT COUNT(*) FROM registrations r
             WHERE r.event_id = ev.id AND r.status IN ('pending', 'approved')) AS taken,
            (SELECT COUNT(*) FROM registrations r
             WHERE r.event_id = ev.id AND r.status = 'pending') AS pending
     FROM events ev
     JOIN organizations o ON o.id = ev.organization_id
     JOIN categories c ON c.id = ev.category_id
     JOIN venues v ON v.id = ev.venue_id
     $whereSql
     ORDER BY ev.start_at DESC, ev.id DESC
     LIMIT " . EVENTS_PER_PAGE . ' OFFSET ' . (int) $pager['offset']
);
$stmt->execute($params);
$events = $stmt->fetchAll();

$orgChoices = event_org_options();
if ($scope === null) {
    // Super admins can filter by any org, including inactive ones.
    $orgChoices = db()->query('SELECT id, acronym FROM organizations ORDER BY acronym')->fetchAll();
}
$categories = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$hasFilters = $q !== '' || $orgFilter !== null || $categoryFilter !== null || $statusFilter !== '';

$pageTitle = 'Events';
$adminNav = 'events';
require __DIR__ . '/../../includes/admin_header.php';
?>

<div class="cluster">
    <p class="muted" id="results-summary" data-live-region><?= e(pagination_summary($pager, 'events')) ?></p>
    <a class="btn btn-primary" href="<?= e(url('admin/events/create.php')) ?>">Create event</a>
</div>

<form class="filter-bar" method="get" action="<?= e(url('admin/events/index.php')) ?>" data-live-filter>
    <div class="form-group">
        <label for="q">Search</label>
        <input class="input" id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="Title or keyword" maxlength="100">
    </div>
    <?php if (count($orgChoices) > 1): ?>
        <div class="form-group">
            <label for="org">Organization</label>
            <select class="select" id="org" name="org">
                <option value="">All</option>
                <?php foreach ($orgChoices as $o): ?>
                    <option value="<?= e($o['id']) ?>"<?= $orgFilter === (int) $o['id'] ? ' selected' : '' ?>><?= e($o['acronym']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endif; ?>
    <div class="form-group">
        <label for="category">Category</label>
        <select class="select" id="category" name="category">
            <option value="">All</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= e($c['id']) ?>"<?= $categoryFilter === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label for="status">Status</label>
        <select class="select" id="status" name="status">
            <option value="">All</option>
            <?php foreach (EVENT_STATUSES as $value => $label): ?>
                <option value="<?= e($value) ?>"<?= $statusFilter === $value ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <button class="btn btn-primary" type="submit">Filter</button>
        <span id="filter-clear" class="cluster" data-live-region><?php if ($hasFilters): ?><a class="btn" href="<?= e(url('admin/events/index.php')) ?>">Clear</a><?php endif; ?></span>
    </div>
</form>

<section id="results" data-live-region>
    <?php if (!$events): ?>
        <div class="empty-state">
            <?php if ($hasFilters): ?>
                <h3>No events match</h3>
                <p>Try a different search or clear the filters.</p>
            <?php else: ?>
                <h3>No events yet</h3>
                <p>Create the first event to start taking registrations.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Event</th>
                        <th scope="col">Starts</th>
                        <th scope="col">Venue</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="num">Registered</th>
                        <th scope="col" class="actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($events as $ev): ?>
                        <tr>
                            <td>
                                <strong><?= e($ev['title']) ?></strong><br>
                                <span class="badge badge-org"><?= e($ev['acronym']) ?></span>
                                <span class="small muted"><?= e($ev['category']) ?></span>
                            </td>
                            <td class="nowrap"><?= e(format_datetime($ev['start_at'])) ?></td>
                            <td><?= e($ev['venue']) ?></td>
                            <td>
                                <span class="badge badge-<?= e($ev['status']) ?>"><?= e(EVENT_STATUSES[$ev['status']]) ?></span>
                                <?php if ((int) $ev['org_active'] !== 1 && $ev['status'] !== 'draft'): ?>
                                    <br><span class="badge badge-cancelled" title="<?= e($ev['acronym']) ?> is inactive, so its events are not shown to students.">Hidden: org inactive</span>
                                <?php endif; ?>
                                <?php if ($ev['status'] === 'draft' && $ev['review_note'] !== null): ?>
                                    <br><span class="badge badge-pending">Returned</span>
                                    <p class="review-note small"><?= nl2br(e($ev['review_note'])) ?></p>
                                <?php endif; ?>
                            </td>
                            <td class="num">
                                <?= e($ev['taken']) ?> / <?= e($ev['capacity']) ?>
                                <?php if ((int) $ev['pending'] > 0): ?><br><span class="badge badge-pending"><?= e($ev['pending']) ?> pending</span><?php endif; ?>
                            </td>
                            <td class="actions">
                                <?php if ($ev['status'] === 'pending_review' && is_super_admin()): ?>
                                    <a class="btn btn-sm btn-primary" href="<?= e(url('admin/events/approvals.php')) ?>">Review</a>
                                <?php elseif ($ev['status'] !== 'draft'): ?>
                                    <a class="btn btn-sm" href="<?= e(url('admin/registrations.php?event_id=' . $ev['id'])) ?>">Registrations</a>
                                <?php endif; ?>
                                <a class="btn btn-sm" href="<?= e(url('admin/events/edit.php?id=' . $ev['id'])) ?>">Edit</a>
                                <form class="inline-form" method="post" action="<?= e(url('admin/events/delete.php')) ?>"
                                      data-confirm="Delete &quot;<?= e($ev['title']) ?>&quot;? This cannot be undone.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= e($ev['id']) ?>">
                                    <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?= pagination_links($pager) ?>
</section>

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
