<?php
require __DIR__ . '/../includes/bootstrap.php';

// Stage 2 layout preview with sample data. There are no admin guards until Stage 3,
// so this page only opens in development. Stage 3 replaces this check with require_admin().
if (APP_ENV !== 'development') {
    abort(404);
}
$adminPreviewRole = 'super_admin';

$pageTitle = 'Dashboard';
$adminNav = 'dashboard';

$stats = [
    ['Total users', 8, ''],
    ['Published events', 5, ''],
    ['Upcoming events', 4, ''],
    ['Total registrations', 23, ''],
    ['Pending registrations', 2, 'stat-warning'],
];
$nextEvents = [
    ['UI/UX Design Fundamentals', '+3 days', 2, 30, 'published'],
    ['Intro to Web Development with PHP and MySQL', '+10 days', 2, 35, 'published'],
    ['Cybersecurity Awareness Seminar', '+14 days', 4, 5, 'published'],
    ['Code for the Community Hackathon', '+21 days', 3, 60, 'published'],
    ['Tech Career Talk: Life After BSIT', '+30 days', 0, 100, 'draft'],
];
$recent = [
    ['Angela Navarro', '2025-90007-SP-0', 'Cybersecurity Awareness Seminar', 'approved', false],
    ['Kristine Bautista', '2024-90005-SP-0', 'Code for the Community Hackathon', 'pending', false],
    ['Miguel Torres', '2024-90006-SP-0', 'Code for the Community Hackathon', 'rejected', false],
    ['Kristine Bautista', '2024-90005-SP-0', 'Intro to Web Development with PHP and MySQL', 'cancelled', false],
    ['Joshua Ramirez', '2023-90004-SP-0', 'Git and GitHub Crash Course', 'approved', true],
];

require __DIR__ . '/../includes/admin_header.php';
?>

<div class="alert alert-info">
    <div class="alert-body">Layout preview with sample data. The real dashboard numbers are built in Stage 9.</div>
</div>

<div class="grid-stats mb-5">
    <?php foreach ($stats as [$label, $value, $class]): ?>
        <div class="stat <?= e($class) ?>">
            <p class="stat-label"><?= e($label) ?></p>
            <p class="stat-value"><?= e($value) ?></p>
        </div>
    <?php endforeach; ?>
</div>

<div class="grid grid-2">
    <section class="card">
        <div class="card-header">
            <h2>Next 5 upcoming events</h2>
            <a class="btn btn-sm" href="<?= e(url('admin/events/index.php')) ?>">All events</a>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th scope="col">Event</th><th scope="col">Date</th><th scope="col">Status</th><th scope="col" class="num">Registered</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($nextEvents as [$title, $offset, $taken, $capacity, $status]): ?>
                        <tr>
                            <td><?= e($title) ?></td>
                            <td class="nowrap"><?= e(date('M j, Y', strtotime($offset))) ?></td>
                            <td><span class="badge badge-<?= e($status) ?>"><?= e(ucfirst($status)) ?></span></td>
                            <td class="num"><?= e($taken) ?> / <?= e($capacity) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <div class="card-header"><h2>Recent registrations</h2></div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th scope="col">Attendee</th><th scope="col">Event</th><th scope="col">Status</th><th scope="col" class="actions">Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($recent as [$name, $studentNo, $event, $status, $attended]): ?>
                        <tr>
                            <td><?= e($name) ?><br><span class="small muted mono"><?= e($studentNo) ?></span></td>
                            <td><?= e($event) ?></td>
                            <td>
                                <?php if ($attended): ?>
                                    <span class="badge badge-attended">Attended</span>
                                <?php else: ?>
                                    <span class="badge badge-<?= e($status) ?>"><?= e(ucfirst($status)) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="actions">
                                <button class="btn btn-sm" type="button" disabled>Approve</button>
                                <button class="btn btn-sm btn-ghost" type="button" disabled>Reject</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<section class="card mt-5">
    <div class="card-header"><h2>Components</h2></div>
    <div class="card-body stack">
        <form class="filter-bar" method="get" action="">
            <div class="form-group">
                <label for="q">Search</label>
                <input class="input" id="q" name="q" type="search" placeholder="Name or student number" value="<?= e($_GET['q'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="status">Status</label>
                <select class="select" id="status" name="status">
                    <option value="">All</option>
                    <option>Pending</option>
                    <option>Approved</option>
                    <option>Rejected</option>
                    <option>Cancelled</option>
                </select>
            </div>
            <div class="filter-actions">
                <button class="btn btn-primary" type="submit">Filter</button>
            </div>
        </form>

        <div class="form-row">
            <div class="form-group">
                <label for="demo-title">Event title <span class="required" aria-hidden="true">*</span></label>
                <input class="input is-invalid" id="demo-title" value="AB" aria-invalid="true" aria-describedby="demo-title-error">
                <p class="field-error" id="demo-title-error">Title must be 3 to 150 characters.</p>
            </div>
            <div class="form-group">
                <label for="demo-capacity">Capacity</label>
                <input class="input" id="demo-capacity" type="number" min="1" value="40">
                <p class="form-hint">Cannot exceed the venue's maximum capacity.</p>
            </div>
        </div>

        <div class="cluster">
            <button class="btn btn-primary" type="button">Primary</button>
            <button class="btn" type="button">Default</button>
            <button class="btn btn-outline" type="button">Outline</button>
            <button class="btn btn-accent" type="button">Accent</button>
            <button class="btn btn-danger" type="button">Delete</button>
            <button class="btn btn-ghost" type="button">Ghost</button>
            <button class="btn btn-primary" type="button" disabled>Disabled</button>
            <button class="btn btn-primary is-loading" type="button" aria-busy="true">Saving</button>
        </div>

        <div class="cluster">
            <span class="badge badge-pending">Pending</span>
            <span class="badge badge-approved">Approved</span>
            <span class="badge badge-rejected">Rejected</span>
            <span class="badge badge-cancelled">Cancelled</span>
            <span class="badge badge-attended">Attended</span>
            <span class="badge badge-draft">Draft</span>
            <span class="badge badge-published">Published</span>
            <span class="badge badge-completed">Completed</span>
            <span class="badge badge-full">FULL</span>
            <span class="badge badge-closed">Registration closed</span>
        </div>

        <div>
            <div class="alert alert-success"><div class="alert-body">Event saved.</div></div>
            <div class="alert alert-error"><div class="alert-body">Capacity cannot be lower than the 12 active registrations.</div></div>
            <div class="alert alert-warning"><div class="alert-body">This event has registrations, so it cannot be deleted. Cancel it instead.</div></div>
        </div>

        <div class="empty-state">
            <h3>No registrations yet</h3>
            <p>When students register for this event, they will appear here.</p>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
