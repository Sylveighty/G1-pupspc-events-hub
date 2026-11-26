<?php
/**
 * Organization form used by admin/organizations/create.php and edit.php.
 * Expects $errors and $org (null when creating).
 */
$isEdit = $org !== null;
$action = $isEdit ? 'admin/organizations/edit.php?id=' . $org['id'] : 'admin/organizations/create.php';
$activeChecked = $_SERVER['REQUEST_METHOD'] === 'POST' ? isset($_POST['is_active']) : (bool) ($org['is_active'] ?? true);
?>
<?php if ($errors): ?>
    <div class="alert alert-error" role="alert"><div class="alert-body">Please fix the highlighted fields.</div></div>
<?php endif; ?>

<form class="form form-wide" method="post" action="<?= e(url($action)) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="form-row">
        <div class="form-group">
            <label for="acronym">Acronym <span class="required" aria-hidden="true">*</span></label>
            <input class="<?= e(input_class($errors, 'acronym')) ?>" id="acronym" name="acronym" type="text"
                   value="<?= e(old('acronym', $org['acronym'] ?? '')) ?>" required minlength="2" maxlength="20"
                   aria-describedby="acronym-hint<?= isset($errors['acronym']) ? ' acronym-error' : '' ?>"<?= isset($errors['acronym']) ? ' aria-invalid="true"' : '' ?>>
            <p class="form-hint" id="acronym-hint">
                Also sets the profile address<?= $isEdit ? ', currently org.php?slug=' . e($org['slug']) : '' ?>.
            </p>
            <?= field_error($errors, 'acronym') ?>
        </div>
        <div class="form-group">
            <label for="course_college">Course or college</label>
            <input class="<?= e(input_class($errors, 'course_college')) ?>" id="course_college" name="course_college" type="text"
                   value="<?= e(old('course_college', $org['course_college'] ?? '')) ?>" maxlength="100" placeholder="BSIT"<?= error_attrs($errors, 'course_college') ?>>
            <?= field_error($errors, 'course_college') ?>
        </div>
    </div>
    <div class="form-group">
        <label for="full_name">Full name <span class="required" aria-hidden="true">*</span></label>
        <input class="<?= e(input_class($errors, 'full_name')) ?>" id="full_name" name="full_name" type="text"
               value="<?= e(old('full_name', $org['full_name'] ?? '')) ?>" required minlength="3" maxlength="150"<?= error_attrs($errors, 'full_name') ?>>
        <?= field_error($errors, 'full_name') ?>
    </div>
    <div class="form-group">
        <label for="description">Description</label>
        <textarea class="<?= e(input_class($errors, 'description', 'textarea')) ?>" id="description" name="description"
                  maxlength="2000"<?= error_attrs($errors, 'description') ?>><?= e(old('description', $org['description'] ?? '')) ?></textarea>
        <?= field_error($errors, 'description') ?>
    </div>
    <div class="form-group">
        <label for="logo">Logo</label>
        <?php if (!empty($org['logo_path'])): ?>
            <div class="current-image">
                <img src="<?= e(url($org['logo_path'])) ?>" alt="Current logo of <?= e($org['acronym']) ?>" class="current-logo">
                <label class="check"><input type="checkbox" name="remove_logo" value="1"> Remove current logo</label>
            </div>
        <?php endif; ?>
        <input class="<?= e(input_class($errors, 'logo')) ?>" id="logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp"
               aria-describedby="logo-hint<?= isset($errors['logo']) ? ' logo-error' : '' ?>"<?= isset($errors['logo']) ? ' aria-invalid="true"' : '' ?>>
        <p class="form-hint" id="logo-hint">JPG, PNG or WEBP, up to 1 MB. A square image works best.<?= !empty($org['logo_path']) ? ' Choosing a file replaces the current logo.' : '' ?></p>
        <?= field_error($errors, 'logo') ?>
    </div>
    <div class="form-group">
        <label class="check"><input type="checkbox" name="is_active" value="1"<?= $activeChecked ? ' checked' : '' ?><?= error_attrs($errors, 'is_active') ?>> Active</label>
        <p class="form-hint">Inactive organizations and their events are hidden from the public site. Their records are kept.</p>
        <?= field_error($errors, 'is_active') ?>
    </div>
    <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Add organization' ?></button>
        <a class="btn" href="<?= e(url('admin/organizations/index.php')) ?>">Cancel</a>
    </div>
</form>
