<?php
/** Public layout, bottom half. Uses $siteOrg from header.php. */
?>
</main>

<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <?php if ($siteOrg): ?>
                    <h2><?= e($siteOrg['acronym']) ?></h2>
                    <p>
                        <strong><?= e($siteOrg['full_name']) ?></strong>
                        <?php if (!empty($siteOrg['course_college'])): ?>
                            <br><?= e($siteOrg['course_college']) ?>
                        <?php endif; ?>
                    </p>
                    <?php if (!empty($siteOrg['description'])): ?>
                        <p class="small"><?= e($siteOrg['description']) ?></p>
                    <?php endif; ?>
                <?php else: ?>
                    <h2><?= e(APP_NAME) ?></h2>
                <?php endif; ?>
            </div>
            <div>
                <h2>Explore</h2>
                <ul class="footer-links">
                    <li><a href="<?= e(url('events.php')) ?>">Browse events</a></li>
                    <?php if (active_org_count() > 1): ?>
                        <li><a href="<?= e(url('organizations.php')) ?>">Organizations</a></li>
                    <?php endif; ?>
                    <li><a href="<?= e(url('about.php')) ?>">About this site</a></li>
                </ul>
            </div>
            <div>
                <h2>Your account</h2>
                <ul class="footer-links">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li><a href="<?= e(url('my-registrations.php')) ?>">My Registrations</a></li>
                        <li><a href="<?= e(url('profile.php')) ?>">Profile</a></li>
                    <?php else: ?>
                        <li><a href="<?= e(url('login.php')) ?>">Log in</a></li>
                        <li><a href="<?= e(url('register.php')) ?>">Create an account</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            &copy; <?= e(date('Y')) ?> <?= e(APP_NAME) ?>. Built by students, for students.
        </div>
    </div>
</footer>
</body>
</html>
