<?php
require __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect('index.php');
}

const STUDENT_NO_PATTERN = '/^\d{4}-\d{5}-[A-Z]{2}-\d$/';

$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();

    $fullName = normalize_spaces(post_string('full_name'));
    $studentNo = strtoupper(post_string('student_no'));
    $email = strtolower(post_string('email'));
    $courseSection = normalize_spaces(post_string('course_section'));
    $password = post_raw('password');
    $confirm = post_raw('password_confirm');

    if ($problem = full_name_problem($fullName)) {
        $errors['full_name'] = $problem;
    }

    if ($studentNo === '') {
        $errors['student_no'] = 'Student number is required.';
    } elseif (!preg_match(STUDENT_NO_PATTERN, $studentNo)) {
        $errors['student_no'] = 'Use the format 2024-12345-SP-0.';
    }

    if ($email === '') {
        $errors['email'] = 'Email is required.';
    } elseif (strlen($email) > 150 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Enter a valid email address.';
    }

    if ($problem = course_section_problem($courseSection)) {
        $errors['course_section'] = $problem;
    }

    if ($problem = password_problem($password)) {
        $errors['password'] = $problem;
    }
    if ($confirm === '') {
        $errors['password_confirm'] = 'Confirm your password.';
    } elseif (!hash_equals($password, $confirm)) {
        $errors['password_confirm'] = 'Passwords do not match.';
    }

    // Duplicate checks, only once the values themselves are valid.
    if (!isset($errors['email'])) {
        $stmt = db()->prepare('SELECT 1 FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetchColumn()) {
            $errors['email'] = 'An account with this email already exists. Log in instead.';
        }
    }
    if (!isset($errors['student_no'])) {
        $stmt = db()->prepare('SELECT 1 FROM users WHERE student_no = ?');
        $stmt->execute([$studentNo]);
        if ($stmt->fetchColumn()) {
            $errors['student_no'] = 'An account with this student number already exists.';
        }
    }

    if (!$errors) {
        try {
            $stmt = db()->prepare(
                "INSERT INTO users (student_no, full_name, email, course_section, password_hash, role, is_active)
                 VALUES (?, ?, ?, ?, ?, 'student', 1)"
            );
            $stmt->execute([$studentNo, $fullName, $email, $courseSection, password_hash($password, PASSWORD_DEFAULT)]);
            $userId = (int) db()->lastInsertId();
        } catch (PDOException $ex) {
            // Another request registered the same email or student number in the meantime.
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            $errors['email'] = 'An account with this email or student number already exists.';
        }

        if (!$errors) {
            login_user(['id' => $userId, 'role' => 'student', 'full_name' => $fullName]);
            flash('success', 'Your account has been created. Welcome, ' . $fullName . '!');
            redirect(take_intended_url('index.php', false));
        }
    }
}

$pageTitle = 'Create an account';
$activeNav = 'register';
require __DIR__ . '/includes/header.php';
?>

<section class="auth-section">
    <div class="container">
        <div class="card auth-card auth-card-wide">
            <div class="card-body">
                <h1>Create an account</h1>
                <p class="muted">Register once to sign up for events, get QR tickets and download your certificates.</p>

                <?php if ($errors): ?>
                    <div class="alert alert-error" role="alert"><div class="alert-body">Please fix the highlighted fields.</div></div>
                <?php endif; ?>

                <form class="form" method="post" action="<?= e(url('register.php')) ?>">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="full_name">Full name <span class="required" aria-hidden="true">*</span></label>
                        <input class="<?= e(input_class($errors, 'full_name')) ?>" id="full_name" name="full_name" type="text"
                               value="<?= e(old('full_name')) ?>" autocomplete="name" required minlength="2" maxlength="100"<?= error_attrs($errors, 'full_name') ?>>
                        <?= field_error($errors, 'full_name') ?>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="student_no">Student number <span class="required" aria-hidden="true">*</span></label>
                            <input class="<?= e(input_class($errors, 'student_no')) ?>" id="student_no" name="student_no" type="text"
                                   value="<?= e(old('student_no')) ?>" required maxlength="20" pattern="\d{4}-\d{5}-[A-Za-z]{2}-\d"
                                   placeholder="2024-12345-SP-0" aria-describedby="student_no-hint<?= isset($errors['student_no']) ? ' student_no-error' : '' ?>"<?= isset($errors['student_no']) ? ' aria-invalid="true"' : '' ?>>
                            <p class="form-hint" id="student_no-hint">Format: 2024-12345-SP-0</p>
                            <?= field_error($errors, 'student_no') ?>
                        </div>
                        <div class="form-group">
                            <label for="course_section">Course and section <span class="required" aria-hidden="true">*</span></label>
                            <input class="<?= e(input_class($errors, 'course_section')) ?>" id="course_section" name="course_section" type="text"
                                   value="<?= e(old('course_section')) ?>" required maxlength="50" placeholder="BSIT 3-1"<?= error_attrs($errors, 'course_section') ?>>
                            <?= field_error($errors, 'course_section') ?>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="email">Email <span class="required" aria-hidden="true">*</span></label>
                        <input class="<?= e(input_class($errors, 'email')) ?>" id="email" name="email" type="email"
                               value="<?= e(old('email')) ?>" autocomplete="email" required maxlength="150"<?= error_attrs($errors, 'email') ?>>
                        <?= field_error($errors, 'email') ?>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="password">Password <span class="required" aria-hidden="true">*</span></label>
                            <input class="<?= e(input_class($errors, 'password')) ?>" id="password" name="password" type="password"
                                   autocomplete="new-password" required minlength="8" maxlength="72"
                                   aria-describedby="password-hint<?= isset($errors['password']) ? ' password-error' : '' ?>"<?= isset($errors['password']) ? ' aria-invalid="true"' : '' ?>>
                            <p class="form-hint" id="password-hint">At least 8 characters, with a letter and a number.</p>
                            <?= field_error($errors, 'password') ?>
                        </div>
                        <div class="form-group">
                            <label for="password_confirm">Confirm password <span class="required" aria-hidden="true">*</span></label>
                            <input class="<?= e(input_class($errors, 'password_confirm')) ?>" id="password_confirm" name="password_confirm" type="password"
                                   autocomplete="new-password" required<?= error_attrs($errors, 'password_confirm') ?>>
                            <?= field_error($errors, 'password_confirm') ?>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button class="btn btn-primary btn-block" type="submit">Create account</button>
                    </div>
                </form>

                <p class="auth-switch">Already registered? <a href="<?= e(url('login.php')) ?>">Log in</a></p>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
