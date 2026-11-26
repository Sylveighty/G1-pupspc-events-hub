<?php
/**
 * Square org mark: the org logo if uploaded, otherwise its first letter.
 * Uses $siteOrg (from default_org()). Falls back to APP_NAME when no org is active.
 */
$markLabel = $siteOrg['acronym'] ?? APP_NAME;
?>
<span class="brand-mark" aria-hidden="true">
    <?php if (!empty($siteOrg['logo_path'])): ?>
        <img src="<?= e(url($siteOrg['logo_path'])) ?>" alt="">
    <?php else: ?>
        <?= e(mb_substr($markLabel, 0, 1)) ?>
    <?php endif; ?>
</span>
