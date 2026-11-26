<?php
/** Renders queued flash messages. Included by both layouts. */
$flashMessages = flashes();
if ($flashMessages): ?>
    <div class="container flash-area" role="status" aria-live="polite">
        <?php foreach ($flashMessages as $flashMessage): ?>
            <div class="alert alert-<?= e($flashMessage['type']) ?>">
                <div class="alert-body"><?= e($flashMessage['message']) ?></div>
                <button class="alert-close" type="button" aria-label="Dismiss message">&times;</button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif;
