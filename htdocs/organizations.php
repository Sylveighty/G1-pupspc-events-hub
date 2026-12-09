<?php
require __DIR__ . '/includes/bootstrap.php';

// Hidden from the nav while only one org is active, but the page always works.
$orgs = active_organizations();

$pageTitle = 'Organizations';
$activeNav = 'organizations';
require __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div class="container">
        <h1>Organizations</h1>
        <p class="lead">The student organizations that host events on <?= e(APP_NAME) ?>.</p>
    </div>
</section>

<section class="section band">
    <div class="container">
        <?php if ($orgs): ?>
            <ul class="event-list event-list-3">
                <?php foreach ($orgs as $o): ?>
                    <li class="event-card">
                        <div class="event-card-head">
                            <?php if ($o['logo_path']): ?>
                                <img class="org-logo" src="<?= e(url($o['logo_path'])) ?>" alt="" width="72" height="72">
                            <?php else: ?>
                                <span class="date-chip" aria-hidden="true"><b><?= e(mb_substr($o['acronym'], 0, 1)) ?></b></span>
                            <?php endif; ?>
                            <div>
                                <span class="eyebrow"><?= $o['course_college'] ? e($o['course_college']) : 'Student organization' ?></span>
                                <h3><a href="<?= e(url('org.php?slug=' . rawurlencode($o['slug']))) ?>"><?= e($o['acronym']) ?></a></h3>
                            </div>
                        </div>
                        <p class="muted"><?= e($o['full_name']) ?></p>
                        <div class="event-card-foot">
                            <span class="badge badge-open"><?= e($o['upcoming_count']) ?> upcoming event<?= (int) $o['upcoming_count'] === 1 ? '' : 's' ?></span>
                            <a class="btn btn-sm" href="<?= e(url('org.php?slug=' . rawurlencode($o['slug']))) ?>" aria-label="View <?= e($o['acronym']) ?>">View profile</a>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <div class="empty-state"><h3>No organizations yet</h3><p>Active organizations appear here.</p></div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
