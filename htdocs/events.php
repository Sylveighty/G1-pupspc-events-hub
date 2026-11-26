<?php
require __DIR__ . '/includes/bootstrap.php';

const PUBLIC_EVENTS_PER_PAGE = 9;

$multiOrg = active_org_count() > 1;
$orgs = $multiOrg ? active_organizations() : [];
$categories = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();

$filters = [
    'q'           => mb_substr(query_string('q'), 0, 100),
    'org_id'      => $multiOrg ? int_param($_GET, 'org') : null,
    'category_id' => int_param($_GET, 'category'),
    'when'        => in_array(query_string('when'), ['upcoming', 'past'], true) ? query_string('when') : '',
];
$hasFilters = $filters['q'] !== '' || $filters['org_id'] || $filters['category_id'] || $filters['when'] !== '';

$pager = paginate(count_public_events($filters), PUBLIC_EVENTS_PER_PAGE);
$events = find_public_events($filters, PUBLIC_EVENTS_PER_PAGE, $pager['offset']);
$showOrgBadge = $multiOrg;

$pageTitle = 'Events';
$activeNav = 'events';
require __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div class="container">
        <span class="eyebrow">Events</span>
        <h1>Browse events</h1>
        <p>Seminars, workshops, competitions and more. Open an event to see the details and register.</p>
    </div>
</section>

<section class="section-tight">
    <div class="container">
        <form class="filter-bar" method="get" action="<?= e(url('events.php')) ?>" role="search">
            <div class="form-group">
                <label for="q">Search</label>
                <input class="input" id="q" name="q" type="search" value="<?= e($filters['q']) ?>" placeholder="Title or keyword" maxlength="100">
            </div>
            <?php if ($multiOrg): ?>
                <div class="form-group">
                    <label for="org">Organization</label>
                    <select class="select" id="org" name="org">
                        <option value="">All organizations</option>
                        <?php foreach ($orgs as $o): ?>
                            <option value="<?= e($o['id']) ?>"<?= $filters['org_id'] === (int) $o['id'] ? ' selected' : '' ?>><?= e($o['acronym']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <div class="form-group">
                <label for="category">Category</label>
                <select class="select" id="category" name="category">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= e($c['id']) ?>"<?= $filters['category_id'] === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="when">When</label>
                <select class="select" id="when" name="when">
                    <option value="">Upcoming and past</option>
                    <option value="upcoming"<?= $filters['when'] === 'upcoming' ? ' selected' : '' ?>>Upcoming</option>
                    <option value="past"<?= $filters['when'] === 'past' ? ' selected' : '' ?>>Past</option>
                </select>
            </div>
            <div class="filter-actions">
                <button class="btn btn-primary" type="submit">Search</button>
                <?php if ($hasFilters): ?>
                    <a class="btn btn-ghost" href="<?= e(url('events.php')) ?>">Clear</a>
                <?php endif; ?>
            </div>
        </form>

        <?php if ($events): ?>
            <p class="muted small" aria-live="polite"><?= e(pagination_summary($pager, $pager['total'] === 1 ? 'event' : 'events')) ?></p>
            <div class="grid grid-3">
                <?php foreach ($events as $ev): ?>
                    <?php require APP_ROOT . '/includes/event_card.php'; ?>
                <?php endforeach; ?>
            </div>
            <?= pagination_links($pager) ?>
        <?php else: ?>
            <div class="empty-state">
                <?php if ($hasFilters): ?>
                    <h3>No events match your search</h3>
                    <p>Try other keywords or clear the filters.</p>
                    <a class="btn" href="<?= e(url('events.php')) ?>">Clear filters</a>
                <?php else: ?>
                    <h3>No events yet</h3>
                    <p>New events are posted here as soon as officers publish them.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
