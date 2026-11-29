<?php
/**
 * Event list shown when an admin page needs an event first.
 * Expects $pickerEvents (from admin_event_choices()) and $pickerTarget, e.g. 'admin/checkin.php'.
 */
?>
<?php if (!$pickerEvents): ?>
    <div class="empty-state">
        <h2>No events yet</h2>
        <p>Published, completed and cancelled events of your organization appear here.</p>
    </div>
<?php else: ?>
    <p>Choose an event:</p>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">Event</th>
                    <th scope="col">Starts</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="num">Pending</th>
                    <th scope="col" class="num">Approved</th>
                    <th scope="col" class="num">Checked in</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pickerEvents as $pe): ?>
                    <tr>
                        <td>
                            <a href="<?= e(url($pickerTarget . '?event_id=' . $pe['id'])) ?>"><?= e($pe['title']) ?></a>
                            <span class="badge badge-org"><?= e($pe['acronym']) ?></span>
                        </td>
                        <td><?= e(format_datetime($pe['start_at'])) ?></td>
                        <td><span class="badge badge-<?= e($pe['status']) ?>"><?= e(EVENT_STATUSES[$pe['status']]) ?></span></td>
                        <td class="num"><?= e((int) $pe['pending']) ?></td>
                        <td class="num"><?= e((int) $pe['approved']) ?> / <?= e($pe['capacity']) ?></td>
                        <td class="num"><?= e((int) $pe['checked_in']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
