<?php
/** Renders queued flash messages. Included by both layouts. */
foreach (flashes() as $flashMessage): ?>
    <div class="alert alert-<?= e($flashMessage['type']) ?>" role="<?= $flashMessage['type'] === 'error' ? 'alert' : 'status' ?>">
        <?= e($flashMessage['message']) ?>
    </div>
<?php endforeach;
