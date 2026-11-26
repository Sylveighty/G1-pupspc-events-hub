<?php
/**
 * Venue form used by admin/venues/index.php (add) and edit.php.
 * Expects $errors and $venue (null when adding).
 */
$isEdit = $venue !== null;
$action = $isEdit ? 'admin/venues/edit.php?id=' . $venue['id'] : 'admin/venues/index.php';
?>
<form class="form" method="post" action="<?= e(url($action)) ?>">
    <?= csrf_field() ?>
    <div class="form-group">
        <label for="name">Name <span class="required" aria-hidden="true">*</span></label>
        <input class="<?= e(input_class($errors, 'name')) ?>" id="name" name="name" type="text"
               value="<?= e(old('name', $venue['name'] ?? '')) ?>" required minlength="2" maxlength="100"<?= error_attrs($errors, 'name') ?>>
        <?= field_error($errors, 'name') ?>
    </div>
    <div class="form-group">
        <label for="location">Location</label>
        <input class="<?= e(input_class($errors, 'location')) ?>" id="location" name="location" type="text"
               value="<?= e(old('location', $venue['location'] ?? '')) ?>" maxlength="150" placeholder="Building and floor"<?= error_attrs($errors, 'location') ?>>
        <?= field_error($errors, 'location') ?>
    </div>
    <div class="form-group">
        <label for="max_capacity">Maximum capacity <span class="required" aria-hidden="true">*</span></label>
        <input class="<?= e(input_class($errors, 'max_capacity')) ?>" id="max_capacity" name="max_capacity" type="number"
               value="<?= e(old('max_capacity', (string) ($venue['max_capacity'] ?? ''))) ?>" required min="1" max="100000" step="1"<?= error_attrs($errors, 'max_capacity') ?>>
        <?= field_error($errors, 'max_capacity') ?>
    </div>
    <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Add venue' ?></button>
        <?php if ($isEdit): ?>
            <a class="btn" href="<?= e(url('admin/venues/index.php')) ?>">Cancel</a>
        <?php endif; ?>
    </div>
</form>
