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
        <span class="eyebrow">Organizations</span>
        <h1>Student organizations</h1>
        <p>The organizations that host events on <?= e(APP_NAME) ?>. Open one to see its upcoming and past events.</p>
    </div>
</section>

<section class="section-tight">
    <div class="container">
        <?php if ($orgs): ?>
            <div class="grid grid-3">
                <?php foreach ($orgs as $o): ?>
                    <article class="card org-card">
                        <div class="card-body">
                            <span class="brand-mark org-card-mark" aria-hidden="true">
                                <?php if ($o['logo_path']): ?>
                                    <img src="<?= e(url($o['logo_path'])) ?>" alt="">
                                <?php else: ?>
                                    <?= e(mb_substr($o['acronym'], 0, 1)) ?>
                                <?php endif; ?>
                            </span>
                            <div>
                                <h2 class="org-card-title">
                                    <a href="<?= e(url('org.php?slug=' . $o['slug'])) ?>"><?= e($o['acronym']) ?></a>
                                </h2>
                                <p class="org-card-name"><?= e($o['full_name']) ?></p>
                                <p class="muted small">
                                    <?= e($o['course_college'] ?? '') ?><?= $o['course_college'] ? ' &middot; ' : '' ?>
                                    <?= e($o['upcoming_count']) ?> upcoming event<?= (int) $o['upcoming_count'] === 1 ? '' : 's' ?>
                                </p>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <h3>No organizations yet</h3>
                <p>Organizations appear here once a site administrator adds them.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
