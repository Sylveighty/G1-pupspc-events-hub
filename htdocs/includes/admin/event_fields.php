<?php
/**
 * Event form used by admin/events/create.php and edit.php.
 * Expects $errors, $event (null when creating), $orgOptions, $categories, $venues.
 */
$isEdit = $event !== null;
$action = $isEdit ? 'admin/events/edit.php?id=' . $event['id'] : 'admin/events/create.php';
$defaultOrgId = (string) ($event['organization_id'] ?? (default_org()['id'] ?? ''));
$selectedOrg = old('organization_id', $defaultOrgId);
$selectedCategory = old('category_id', (string) ($event['category_id'] ?? ''));
$selectedVenue = old('venue_id', (string) ($event['venue_id'] ?? ''));
$selectedStatus = old('status', $event['status'] ?? 'draft');
$approval = old('requires_approval', (string) ($event['requires_approval'] ?? '0'));
$bannerLost = $errors && !isset($errors['banner']) && (($_FILES['banner']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK);
?>
<?php if ($errors): ?>
    <div class="alert alert-error" role="alert">Please fix the highlighted fields.</div>
<?php endif; ?>

<form class="form" method="post" action="<?= e(url($action)) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <fieldset>
        <legend>Details</legend>
        <div class="form-group">
            <label for="organization_id">Organizing organization <span class="required" aria-hidden="true">*</span></label>
            <select class="<?= e(input_class($errors, 'organization_id', 'select')) ?>" id="organization_id" name="organization_id" required<?= error_attrs($errors, 'organization_id') ?>>
                <?php foreach ($orgOptions as $o): ?>
                    <option value="<?= e($o['id']) ?>"<?= (string) $o['id'] === $selectedOrg ? ' selected' : '' ?>>
                        <?= e($o['acronym'] . ': ' . $o['full_name'] . ((int) $o['is_active'] === 1 ? '' : ' (inactive)')) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (array_filter($orgOptions, static fn ($o) => (int) $o['is_active'] !== 1)): ?>
                <p class="form-hint">Events of an organization marked (inactive) are hidden from the public site, even when published, until a super admin activates the organization.</p>
            <?php endif; ?>
            <?= field_error($errors, 'organization_id') ?>
        </div>
        <div class="form-group">
            <label for="title">Title <span class="required" aria-hidden="true">*</span></label>
            <input class="<?= e(input_class($errors, 'title')) ?>" id="title" name="title" type="text"
                   value="<?= e(old('title', $event['title'] ?? '')) ?>" required minlength="3" maxlength="150"<?= error_attrs($errors, 'title') ?>>
            <?= field_error($errors, 'title') ?>
        </div>
        <div class="form-group">
            <label for="description">Description <span class="required" aria-hidden="true">*</span></label>
            <textarea class="<?= e(input_class($errors, 'description', 'textarea')) ?>" id="description" name="description" rows="6"
                      required maxlength="10000"<?= error_attrs($errors, 'description') ?>><?= e(old('description', $event['description'] ?? '')) ?></textarea>
            <?= field_error($errors, 'description') ?>
        </div>
        <div>
            <div class="form-group">
                <label for="category_id">Category <span class="required" aria-hidden="true">*</span></label>
                <select class="<?= e(input_class($errors, 'category_id', 'select')) ?>" id="category_id" name="category_id" required<?= error_attrs($errors, 'category_id') ?>>
                    <option value="">Choose a category</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= e($c['id']) ?>"<?= (string) $c['id'] === $selectedCategory ? ' selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'category_id') ?>
            </div>
            <div class="form-group">
                <label for="venue_id">Venue <span class="required" aria-hidden="true">*</span></label>
                <select class="<?= e(input_class($errors, 'venue_id', 'select')) ?>" id="venue_id" name="venue_id" required<?= error_attrs($errors, 'venue_id') ?>>
                    <option value="">Choose a venue</option>
                    <?php foreach ($venues as $v): ?>
                        <option value="<?= e($v['id']) ?>" data-max="<?= e($v['max_capacity']) ?>"<?= (string) $v['id'] === $selectedVenue ? ' selected' : '' ?>>
                            <?= e($v['name'] . ' (max ' . $v['max_capacity'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'venue_id') ?>
            </div>
        </div>
    </fieldset>

    <fieldset>
        <legend>Schedule and slots</legend>
        <div>
            <div class="form-group">
                <label for="start_at">Starts <span class="required" aria-hidden="true">*</span></label>
                <input class="<?= e(input_class($errors, 'start_at')) ?>" id="start_at" name="start_at" type="datetime-local"
                       value="<?= e(old('start_at', to_datetime_local($event['start_at'] ?? null))) ?>" required<?= error_attrs($errors, 'start_at') ?>>
                <?= field_error($errors, 'start_at') ?>
            </div>
            <div class="form-group">
                <label for="end_at">Ends <span class="required" aria-hidden="true">*</span></label>
                <input class="<?= e(input_class($errors, 'end_at')) ?>" id="end_at" name="end_at" type="datetime-local"
                       value="<?= e(old('end_at', to_datetime_local($event['end_at'] ?? null))) ?>" required<?= error_attrs($errors, 'end_at') ?>>
                <?= field_error($errors, 'end_at') ?>
            </div>
        </div>
        <div>
            <div class="form-group">
                <label for="registration_deadline">Registration deadline <span class="required" aria-hidden="true">*</span></label>
                <input class="<?= e(input_class($errors, 'registration_deadline')) ?>" id="registration_deadline" name="registration_deadline" type="datetime-local"
                       value="<?= e(old('registration_deadline', to_datetime_local($event['registration_deadline'] ?? null))) ?>" required
                       aria-describedby="registration_deadline-hint<?= isset($errors['registration_deadline']) ? ' registration_deadline-error' : '' ?>"<?= isset($errors['registration_deadline']) ? ' aria-invalid="true"' : '' ?>>
                <p class="form-hint" id="registration_deadline-hint">On or before the start.</p>
                <?= field_error($errors, 'registration_deadline') ?>
            </div>
            <div class="form-group">
                <label for="capacity">Capacity <span class="required" aria-hidden="true">*</span></label>
                <input class="<?= e(input_class($errors, 'capacity')) ?>" id="capacity" name="capacity" type="number"
                       value="<?= e(old('capacity', (string) ($event['capacity'] ?? ''))) ?>" required min="1" max="100000" step="1"
                       aria-describedby="capacity-hint<?= isset($errors['capacity']) ? ' capacity-error' : '' ?>"<?= isset($errors['capacity']) ? ' aria-invalid="true"' : '' ?>>
                <p class="form-hint" id="capacity-hint">
                    Cannot exceed the venue's maximum<?= $isEdit ? ' or go below the ' . e($activeRegistrations) . ' active registrations' : '' ?>.
                </p>
                <?= field_error($errors, 'capacity') ?>
            </div>
        </div>
        <div>
            <div class="form-group">
                <label for="requires_approval">Student registrations</label>
                <select class="select" id="requires_approval" name="requires_approval" aria-describedby="requires_approval-hint">
                    <option value="0"<?= $approval !== '1' ? ' selected' : '' ?>>Approved automatically</option>
                    <option value="1"<?= $approval === '1' ? ' selected' : '' ?>>Each registration needs officer approval</option>
                </select>
                <p class="form-hint" id="requires_approval-hint">About student sign-ups, approved under Registrations. To have the event itself approved, set Status to Pending review.</p>
            </div>
            <div class="form-group">
                <label for="status">Status <span class="required" aria-hidden="true">*</span></label>
                <select class="<?= e(input_class($errors, 'status', 'select')) ?>" id="status" name="status" required
                        aria-describedby="status-hint<?= isset($errors['status']) ? ' status-error' : '' ?>"<?= isset($errors['status']) ? ' aria-invalid="true"' : '' ?>>
                    <?php foreach (event_status_options($event ?? null) as $value => $label): ?>
                        <option value="<?= e($value) ?>"<?= $value === $selectedStatus ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="form-hint" id="status-hint">Only published events appear on the public site. Pending review sends the event to a super admin, who approves and publishes it. Completed is only allowed once the event has started.</p>
                <?= field_error($errors, 'status') ?>
            </div>
        </div>
    </fieldset>

    <fieldset>
        <legend>Banner</legend>
        <div class="form-group">
            <?php if (!empty($event['banner_path'])): ?>
                <div>
                    <img src="<?= e(url($event['banner_path'])) ?>" alt="Current banner" width="240">
                    <label class="check"><input type="checkbox" name="remove_banner" value="1"> Remove current banner</label>
                </div>
            <?php endif; ?>
            <label for="banner">Banner image</label>
            <input class="<?= e(input_class($errors, 'banner')) ?>" id="banner" name="banner" type="file" accept="image/jpeg,image/png,image/webp"
                   aria-describedby="banner-hint<?= isset($errors['banner']) ? ' banner-error' : '' ?>"<?= isset($errors['banner']) ? ' aria-invalid="true"' : '' ?>>
            <p class="form-hint" id="banner-hint">
                JPG, PNG or WEBP, up to 2 MB. A wide image (about 16:9) works best.
                <?= !empty($event['banner_path']) ? 'Choosing a file replaces the current banner.' : '' ?>
            </p>
            <?php if ($bannerLost): ?>
                <p class="form-hint"><strong>Choose the image again.</strong> Files are not kept when the form has errors.</p>
            <?php endif; ?>
            <?= field_error($errors, 'banner') ?>

            <?php // Filled in by main.js; without JavaScript, cards use the full banner. ?>
            <div class="banner-crop" data-banner-crop<?= !empty($event['banner_path']) ? ' data-src="' . e(url($event['banner_path'])) . '"' : '' ?> hidden>
                <p class="banner-crop-title">Card crop</p>
                <p class="form-hint" id="banner-crop-hint">
                    How the banner looks on the smaller event cards in Discover and other lists. Drag the image or use the
                    arrow keys to move it, and the slider to zoom. The full image is still used on the home page and the event page.
                    <?= !empty($event['banner_card_path']) ? 'Moving or zooming replaces the current crop.' : '' ?>
                </p>
                <div class="banner-crop-frame" tabindex="0" role="group" aria-label="Card crop: drag or use the arrow keys to move the image" aria-describedby="banner-crop-hint">
                    <img alt="" draggable="false">
                </div>
                <label for="banner-crop-zoom">Zoom</label>
                <input id="banner-crop-zoom" type="range" min="1" max="3" step="0.01" value="1">
                <input type="file" name="banner_card" accept="image/jpeg,image/webp" hidden>
            </div>
        </div>
    </fieldset>

    <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Create event' ?></button>
        <a class="btn" href="<?= e(url('admin/events/index.php')) ?>">Cancel</a>
    </div>
</form>
