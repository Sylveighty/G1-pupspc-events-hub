<?php
require __DIR__ . '/includes/bootstrap.php';

const ORG_PAST_EVENTS_SHOWN = 6;

$slug = query_string('slug');
$org = null;
if (preg_match('/^[a-z0-9-]{1,50}$/', $slug)) {
    $stmt = db()->prepare(
        'SELECT id, acronym, full_name, slug, course_college, description, logo_path
         FROM organizations WHERE slug = ? AND is_active = 1'
    );
    $stmt->execute([$slug]);
    $org = $stmt->fetch() ?: null;
}
if (!$org) {
    abort(404, 'That organization does not exist or is not active.');
}

$upcoming = find_public_events(['org_id' => (int) $org['id'], 'when' => 'upcoming'], 50);
$past = find_public_events(['org_id' => (int) $org['id'], 'when' => 'past'], ORG_PAST_EVENTS_SHOWN);
$pastTotal = count_public_events(['org_id' => (int) $org['id'], 'when' => 'past']);
$showOrgBadge = false;

$pageTitle = $org['acronym'];
$activeNav = 'organizations';
require __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div class="container org-profile">
        <span class="brand-mark org-profile-mark" aria-hidden="true">
            <?php if ($org['logo_path']): ?>
                <img src="<?= e(url($org['logo_path'])) ?>" alt="">
            <?php else: ?>
                <?= e(mb_substr($org['acronym'], 0, 1)) ?>
            <?php endif; ?>
        </span>
        <div>
            <span class="eyebrow"><?= e($org['course_college'] ?? 'Organization') ?></span>
            <h1><?= e($org['acronym']) ?></h1>
            <p><strong><?= e($org['full_name']) ?></strong></p>
            <?php if ($org['description']): ?>
                <p><?= nl2br(e($org['description'])) ?></p>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section-tight">
    <div class="container">
        <div class="section-head"><h2>Upcoming events</h2></div>
        <?php if ($upcoming): ?>
            <div class="grid grid-3">
                <?php foreach ($upcoming as $ev): ?>
                    <?php require APP_ROOT . '/includes/event_card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <h3>No upcoming events</h3>
                <p><?= e($org['acronym']) ?> has no upcoming events right now. Check back soon.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section-tight">
    <div class="container">
        <div class="section-head">
            <h2>Past events</h2>
            <?php if ($pastTotal > count($past)): ?>
                <a class="btn btn-outline" href="<?= e(url('events.php?when=past' . (active_org_count() > 1 ? '&org=' . $org['id'] : ''))) ?>">See all past events</a>
            <?php endif; ?>
        </div>
        <?php if ($past): ?>
            <div class="grid grid-3">
                <?php foreach ($past as $ev): ?>
                    <?php require APP_ROOT . '/includes/event_card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="muted">No past events yet.</p>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
