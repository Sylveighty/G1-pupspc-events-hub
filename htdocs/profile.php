<?php
require __DIR__ . '/includes/bootstrap.php';

$user = require_login();
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();

    // Only these two fields are editable. Email, student number and role are never read from the form.
    $fullName = normalize_spaces(post_string('full_name'));
    $courseSection = normalize_spaces(post_string('course_section'));

    if ($problem = full_name_problem($fullName)) {
        $errors['full_name'] = $problem;
    }
    if ($problem = course_section_problem($courseSection)) {
        $errors['course_section'] = $problem;
    }

    if (!$errors) {
        $stmt = db()->prepare('UPDATE users SET full_name = ?, course_section = ? WHERE id = ?');
        $stmt->execute([$fullName, $courseSection, (int) $user['id']]);
        $_SESSION['user_name'] = $fullName;
        flash('success', 'Your profile has been updated.');
        redirect('profile.php');
    }
}

$roleLabels = ['student' => 'Student', 'org_admin' => 'Org admin', 'super_admin' => 'Super admin'];

$pageTitle = 'Profile';
$activeNav = 'profile';
require __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div class="container">
        <h1>Your profile</h1>
        <p class="lead">Keep your name and section up to date. They appear on your tickets and certificates.</p>
    </div>
</section>

<section class="page-body band">
<div class="container">
<div class="panel form">
<dl class="detail-list">
    <div><dt>Email</dt><dd><?= e($user['email']) ?></dd></div>
    <div><dt>Student number</dt><dd class="mono"><?= e($user['student_no']) ?></dd></div>
    <div><dt>Account type</dt><dd><?= e($roleLabels[$user['role']] ?? $user['role']) ?></dd></div>
    <div><dt>Member since</dt><dd><?= e(date('F j, Y', strtotime($user['created_at']))) ?></dd></div>
</dl>
<p class="form-hint">To change your email or student number, contact a site administrator.</p>
</div>

<?php if ($errors): ?>
    <div class="alert alert-error" role="alert">Please fix the highlighted fields.</div>
<?php endif; ?>

<form class="form panel" method="post" action="<?= e(url('profile.php')) ?>">
    <?= csrf_field() ?>
    <h2>Edit details</h2>
    <div>
        <div class="form-group">
            <label for="full_name">Full name <span class="required" aria-hidden="true">*</span></label>
            <input class="<?= e(input_class($errors, 'full_name')) ?>" id="full_name" name="full_name" type="text"
                   value="<?= e(old('full_name', $user['full_name'])) ?>" autocomplete="name" required minlength="2" maxlength="100"<?= error_attrs($errors, 'full_name') ?>>
            <?= field_error($errors, 'full_name') ?>
        </div>
        <div class="form-group">
            <label for="course_section">Course and section <span class="required" aria-hidden="true">*</span></label>
            <input class="<?= e(input_class($errors, 'course_section')) ?>" id="course_section" name="course_section" type="text"
                   value="<?= e(old('course_section', $user['course_section'])) ?>" required maxlength="50"<?= error_attrs($errors, 'course_section') ?>>
            <?= field_error($errors, 'course_section') ?>
        </div>
    </div>
    <div class="form-actions">
        <button class="btn btn-primary" type="submit">Save changes</button>
        <a class="btn" href="<?= e(url('change-password.php')) ?>">Change password</a>
    </div>
</form>
</div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
