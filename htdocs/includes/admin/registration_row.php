<?php
/**
 * One row of the registrations table on admin/registrations.php. Also rendered
 * on its own for the JSON answer after an action. Expects $r, $event, $returnQuery.
 */
$active = in_array($r['status'], ['pending', 'approved', 'waitlisted'], true);
$actions = [];
if ($r['status'] !== 'approved') { $actions['approve'] = 'Approve'; }
if ($active && !$r['checked_in_at']) {
    $actions['reject'] = 'Reject';
    $actions['cancel'] = $r['status'] === 'waitlisted' ? 'Remove from waitlist' : 'Cancel';
} ?>
<tr data-row-id="<?= e($r['id']) ?>">
    <td><?= e($r['full_name']) ?></td>
    <td class="nowrap"><?= e($r['student_no']) ?></td>
    <td><?= e($r['course_section']) ?></td>
    <td><span class="badge badge-<?= e($r['status']) ?>"><?= e(REGISTRATION_STATUSES[$r['status']]) ?></span></td>
    <td class="nowrap"><?= e(format_datetime($r['registered_at'])) ?></td>
    <td class="nowrap"><?= $r['checked_in_at'] ? e(format_datetime($r['checked_in_at'])) : '<span class="muted">No</span>' ?></td>
    <td class="actions">
        <form class="inline-form" method="post" action="<?= e(url('admin/registrations.php?event_id=' . $event['id'])) ?>" data-ajax>
            <?= csrf_field() ?>
            <input type="hidden" name="registration_id" value="<?= e($r['id']) ?>">
            <input type="hidden" name="return_query" value="<?= e($returnQuery) ?>">
            <?php foreach ($actions as $value => $label): ?>
                <button class="btn btn-sm" type="submit" name="action" value="<?= e($value) ?>"><?= e($label) ?></button>
            <?php endforeach; ?>
        </form>
        <form class="inline-form" method="post" action="<?= e(url('admin/registrations.php?event_id=' . $event['id'])) ?>" data-ajax
              data-confirm="Delete the registration of <?= e($r['full_name']) ?>? Its check-in and certificate are removed too.">
            <?= csrf_field() ?>
            <input type="hidden" name="registration_id" value="<?= e($r['id']) ?>">
            <input type="hidden" name="return_query" value="<?= e($returnQuery) ?>">
            <button class="btn btn-sm btn-danger" type="submit" name="action" value="delete">Delete</button>
        </form>
    </td>
</tr>
