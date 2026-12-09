<?php
/**
 * Announcement form used by admin/announcements/create.php and edit.php.
 * Expects $errors, $announcement (null when creating) and $orgOptions.
 */
$isEdit = $announcement !== null;
$action = $isEdit ? 'admin/announcements/edit.php?id=' . $announcement['id'] : 'admin/announcements/create.php';
$canPostSiteWide = admin_org_ids() === null;
$defaultOrgId = $isEdit ? (string) ($announcement['organization_id'] ?? '') : ($canPostSiteWide ? '' : (string) ($orgOptions[0]['id'] ?? ''));
$selectedOrg = old('organization_id', $defaultOrgId);
$visible = $errors ? old('is_visible') === '1' : (int) ($announcement['is_visible'] ?? 1) === 1;
?>
<?php if ($errors): ?>
    <div class="alert alert-error" role="alert">Please fix the highlighted fields.</div>
<?php endif; ?>

<form class="form" method="post" action="<?= e(url($action)) ?>">
    <?= csrf_field() ?>

    <div class="form-group">
        <label for="organization_id">Posted for <span class="required" aria-hidden="true">*</span></label>
        <select class="<?= e(input_class($errors, 'organization_id', 'select')) ?>" id="organization_id" name="organization_id"<?= $canPostSiteWide ? '' : ' required' ?><?= error_attrs($errors, 'organization_id') ?>>
            <?php if ($canPostSiteWide): ?>
                <option value=""<?= $selectedOrg === '' ? ' selected' : '' ?>>Everyone (site-wide)</option>
            <?php endif; ?>
            <?php foreach ($orgOptions as $o): ?>
                <option value="<?= e($o['id']) ?>"<?= (string) $o['id'] === $selectedOrg ? ' selected' : '' ?>>
                    <?= e($o['acronym'] . ': ' . $o['full_name'] . ((int) $o['is_active'] === 1 ? '' : ' (inactive)')) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= field_error($errors, 'organization_id') ?>
    </div>
    <div class="form-group">
        <label for="title">Title <span class="required" aria-hidden="true">*</span></label>
        <input class="<?= e(input_class($errors, 'title')) ?>" id="title" name="title" type="text"
               value="<?= e(old('title', $announcement['title'] ?? '')) ?>" required minlength="3" maxlength="<?= e(ANNOUNCEMENT_TITLE_MAX) ?>"<?= error_attrs($errors, 'title') ?>>
        <?= field_error($errors, 'title') ?>
    </div>
    <div class="form-group">
        <label for="body">Message <span class="required" aria-hidden="true">*</span></label>
        <textarea class="<?= e(input_class($errors, 'body', 'textarea')) ?>" id="body" name="body" rows="5"
                  required maxlength="<?= e(ANNOUNCEMENT_BODY_MAX) ?>"<?= error_attrs($errors, 'body') ?>><?= e(old('body', $announcement['body'] ?? '')) ?></textarea>
        <?= field_error($errors, 'body') ?>
    </div>
    <div class="form-group">
        <label class="check"><input type="checkbox" name="is_visible" value="1"<?= $visible ? ' checked' : '' ?>> Show on the site</label>
        <p class="small muted">Visible announcements appear on the home page and on the organization's profile page.</p>
    </div>
    <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Post announcement' ?></button>
        <a class="btn" href="<?= e(url('admin/announcements/index.php')) ?>">Cancel</a>
    </div>
</form>
