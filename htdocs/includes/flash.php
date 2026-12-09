<?php
/** Renders queued flash messages. Included by both layouts. */
$flashMessages = flashes();
if ($flashMessages): ?>
    <div class="container flash-area">
        <?php foreach ($flashMessages as $flashMessage): ?>
            <div class="alert alert-<?= e($flashMessage['type']) ?>" role="<?= $flashMessage['type'] === 'error' ? 'alert' : 'status' ?>">
                <?= e($flashMessage['message']) ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif;
