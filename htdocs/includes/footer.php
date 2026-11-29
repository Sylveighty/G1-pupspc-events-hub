<?php
/** Public layout, bottom half. Uses $siteOrg from header.php. */
?>
</main>

<footer class="site-footer">
    <div class="container">
        <?php if ($siteOrg): ?>
            <p><strong><?= e($siteOrg['acronym']) ?></strong>: <?= e($siteOrg['full_name']) ?><?= !empty($siteOrg['course_college']) ? ', ' . e($siteOrg['course_college']) : '' ?></p>
        <?php endif; ?>
        <p>&copy; <?= e(date('Y')) ?> <?= e(APP_NAME) ?></p>
    </div>
</footer>
</body>
</html>
