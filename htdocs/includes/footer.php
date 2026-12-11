<?php
/** Public layout, bottom half. Uses $siteOrg from header.php. */
?>
</main>

<footer class="site-footer">
    <div class="container">
        <div class="footer-inner">
            <p class="footer-name"><?= e(APP_NAME) ?></p>
            <ul class="footer-links">
                <li><a href="<?= e(url('events.php')) ?>">Discover</a></li>
                <li><a href="<?= e(url('about.php')) ?>">About</a></li>
                <li><a href="<?= e(url('admin/login.php')) ?>">Officer login</a></li>
            </ul>
            <?php require APP_ROOT . '/includes/theme_switch.php'; ?>
        </div>
        <p class="footer-note">
            <?= e(APP_CAMPUS) ?> &middot; Built for experiences beyond the classroom
            <?php if ($siteOrg && active_org_count() < 2): ?>
                <br><?= e($siteOrg['acronym']) ?>: <?= e($siteOrg['full_name']) ?><?= !empty($siteOrg['course_college']) ? ', ' . e($siteOrg['course_college']) : '' ?>
            <?php endif; ?>
            <br>&copy; <?= e(date('Y')) ?> <?= e(APP_NAME) ?>
        </p>
    </div>
</footer>
</body>
</html>
