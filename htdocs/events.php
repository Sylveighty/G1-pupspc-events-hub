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

// Category chips keep the other filters and go back to page 1.
$chipUrl = static fn (?int $categoryId): string => url('events.php') . (($query = http_build_query(array_filter([
    'q'        => $filters['q'],
    'org'      => $filters['org_id'],
    'when'     => $filters['when'],
    'category' => $categoryId,
], static fn ($v) => $v !== '' && $v !== null))) !== '' ? '?' . $query : '');

$resultsHeading = ['upcoming' => 'Upcoming events', 'past' => 'Past events', '' => 'All events'][$filters['when']];
foreach ($categories as $c) {
    if ($filters['category_id'] === (int) $c['id']) {
        $resultsHeading .= ' / ' . $c['name'];
    }
}

$pageTitle = 'Discover events';
$activeNav = 'events';
require __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div class="container">
        <h1>Find your kind<br>of campus experience</h1>
        <p class="lead">Browse what is happening with <?= e($multiOrg ? 'student organizations on campus' : ($siteOrg['acronym'] ?? APP_NAME)) ?>. Pick a topic and make time for something new.</p>

        <form class="search-row" method="get" action="<?= e(url('events.php')) ?>" role="search" data-live-filter>
            <label class="visually-hidden" for="q">Search events</label>
            <input class="input" id="q" name="q" type="search" value="<?= e($filters['q']) ?>" placeholder="Search events" maxlength="100">
            <?php if ($filters['category_id']): ?>
                <input type="hidden" name="category" value="<?= e($filters['category_id']) ?>">
            <?php endif; ?>
            <?php if ($multiOrg): ?>
                <label class="visually-hidden" for="org">Organization</label>
                <select class="select" id="org" name="org">
                    <option value="">All organizations</option>
                    <?php foreach ($orgs as $o): ?>
                        <option value="<?= e($o['id']) ?>"<?= $filters['org_id'] === (int) $o['id'] ? ' selected' : '' ?>><?= e($o['acronym']) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
            <label class="visually-hidden" for="when">When</label>
            <select class="select" id="when" name="when">
                <option value="">Upcoming and past</option>
                <option value="upcoming"<?= $filters['when'] === 'upcoming' ? ' selected' : '' ?>>Upcoming</option>
                <option value="past"<?= $filters['when'] === 'past' ? ' selected' : '' ?>>Past</option>
            </select>
            <button class="btn btn-primary" type="submit">Search events</button>
            <span id="filter-clear" class="cluster" data-live-region><?php if ($hasFilters): ?><a class="btn" href="<?= e(url('events.php')) ?>">Clear</a><?php endif; ?></span>
        </form>

        <?php if ($categories): ?>
            <ul class="chips" aria-label="Filter by category">
                <li><a class="chip" href="<?= e($chipUrl(null)) ?>"<?= $filters['category_id'] ? '' : ' aria-current="page"' ?>>All events</a></li>
                <?php foreach ($categories as $c): ?>
                    <li><a class="chip" href="<?= e($chipUrl((int) $c['id'])) ?>"<?= $filters['category_id'] === (int) $c['id'] ? ' aria-current="page"' : '' ?>><?= e($c['name']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>

<section class="section band" aria-labelledby="results-heading">
    <div class="container" id="results" data-live-region>
        <div class="section-head">
            <div>
                <h2 id="results-heading" class="h3-size"><?= e($resultsHeading) ?></h2>
                <?php if ($events): ?>
                    <p class="muted small"><?= e(pagination_summary($pager, $pager['total'] === 1 ? 'event' : 'events')) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($events): ?>
            <ul class="event-list event-list-3">
                <?php foreach ($events as $ev): ?>
                    <?php require APP_ROOT . '/includes/event_card.php'; ?>
                <?php endforeach; ?>
            </ul>
            <?= pagination_links($pager) ?>
        <?php else: ?>
            <div class="empty-state">
                <?php if ($hasFilters): ?>
                    <h3>No events match</h3>
                    <p>Try another search or <a href="<?= e(url('events.php')) ?>">clear the filters</a>.</p>
                <?php else: ?>
                    <h3>No events yet</h3>
                    <p>New events are posted here as soon as officers publish them.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
