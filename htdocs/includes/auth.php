<?php
declare(strict_types=1);

const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_LOCKOUT_SECONDS = 300;
const ADMIN_ROLES = ['super_admin', 'org_admin'];

/** Whether a user is logged in on this session. */
function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

/** Whether the logged-in user is a super admin or org admin. */
function is_admin(): bool
{
    return in_array($_SESSION['user_role'] ?? '', ADMIN_ROLES, true);
}

/** Whether the logged-in user is a super admin. */
function is_super_admin(): bool
{
    return ($_SESSION['user_role'] ?? '') === 'super_admin';
}

/**
 * The logged-in user's row (without the password hash), or null.
 * Loaded once per request by sync_session_user().
 */
function current_user(): ?array
{
    return $GLOBALS['_current_user'] ?? null;
}

/**
 * Runs on every request from bootstrap. Reloads the logged-in user so that a
 * deactivated, deleted or re-roled account takes effect immediately.
 */
function sync_session_user(): void
{
    if (!isset($_SESSION['user_id'])) {
        return;
    }

    $stmt = db()->prepare(
        'SELECT id, student_no, full_name, email, course_section, role, is_active, created_at
         FROM users WHERE id = ?'
    );
    $stmt->execute([(int) $_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || (int) $user['is_active'] !== 1) {
        end_session();
        flash('error', $user
            ? 'Your account has been deactivated. Contact a site administrator if you think this is a mistake.'
            : 'Your account no longer exists. Please register again or contact a site administrator.');
        return;
    }

    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_name'] = $user['full_name'];
    $GLOBALS['_current_user'] = $user;
}

/**
 * Find an account by email or student number. Returns the full row including
 * password_hash, or null.
 */
function find_user_for_login(string $identifier): ?array
{
    $identifier = trim($identifier);
    if ($identifier === '') {
        return null;
    }
    $stmt = db()->prepare('SELECT * FROM users WHERE email = ? OR student_no = ? LIMIT 1');
    $stmt->execute([strtolower($identifier), strtoupper($identifier)]);
    return $stmt->fetch() ?: null;
}

/** Start an authenticated session for $user (a users row). */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_name'] = $user['full_name'];
    // Fresh CSRF token for the new privilege level.
    unset($_SESSION['csrf_token']);
    clear_login_failures();
}

/** Destroy the session completely, then start a clean one so a flash message can be shown. */
function end_session(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => $p['samesite'],
        ]);
    }
    session_destroy();
    unset($GLOBALS['_current_user']);

    session_start();
    session_regenerate_id(true);
    $_SESSION['_last_activity'] = time();
}

/* ---------- Login rate limiting (per session, see also login_throttle below) ---------- */

/** Seconds left in the current lockout, or 0 when login is allowed. */
function login_lockout_remaining(): int
{
    $until = (int) ($_SESSION['_login_locked_until'] ?? 0);
    $left = $until - time();
    if ($left <= 0 && $until > 0) {
        clear_login_failures();
        return 0;
    }
    return max(0, $left);
}

/** Record a failed attempt. Locks login after LOGIN_MAX_ATTEMPTS failures. */
function record_login_failure(): void
{
    $_SESSION['_login_failures'] = (int) ($_SESSION['_login_failures'] ?? 0) + 1;
    if ($_SESSION['_login_failures'] >= LOGIN_MAX_ATTEMPTS) {
        $_SESSION['_login_locked_until'] = time() + LOGIN_LOCKOUT_SECONDS;
    }
}

function clear_login_failures(): void
{
    unset($_SESSION['_login_failures'], $_SESSION['_login_locked_until']);
}

/* ---------- Login rate limiting (per account, stored in login_throttle) ---------- */

/*
 * The session limit above is reset by clearing cookies, so failures are also
 * counted in the database. The key is the account when the identifier matches
 * one (so email and student number share one counter), otherwise the typed
 * identifier itself. Unknown identifiers lock the same way as real accounts,
 * so the lockout message does not reveal which accounts exist.
 */

/** Throttle key for a login attempt: sha256 of "u:<user id>" or "i:<identifier>". */
function login_throttle_key(?array $user, string $identifier): string
{
    return hash('sha256', $user !== null ? 'u:' . (int) $user['id'] : 'i:' . strtolower(trim($identifier)));
}

/** Seconds left in this key's lockout, or 0. */
function login_throttle_remaining(string $key): int
{
    $stmt = db()->prepare(
        'SELECT GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), locked_until)) FROM login_throttle WHERE key_hash = ?'
    );
    $stmt->execute([$key]);
    return (int) $stmt->fetchColumn();
}

/** Count a failed attempt for $key. The LOGIN_MAX_ATTEMPTS-th failure starts a lockout and resets the count. */
function login_throttle_fail(string $key): void
{
    $pdo = db();
    // Rows untouched for a day are no longer useful.
    $pdo->exec('DELETE FROM login_throttle WHERE last_failure_at < NOW() - INTERVAL 1 DAY');
    $pdo->prepare(
        'INSERT INTO login_throttle (key_hash, failures, locked_until, last_failure_at) VALUES (?, 1, NULL, NOW())
         ON DUPLICATE KEY UPDATE failures = failures + 1, last_failure_at = NOW()'
    )->execute([$key]);
    $pdo->prepare(
        'UPDATE login_throttle SET locked_until = NOW() + INTERVAL ? SECOND, failures = 0
         WHERE key_hash = ? AND failures >= ?'
    )->execute([LOGIN_LOCKOUT_SECONDS, $key, LOGIN_MAX_ATTEMPTS]);
}

/** Forget the failures for a user, after a successful login or a password reset by an admin. */
function login_throttle_clear_user(int $userId): void
{
    db()->prepare('DELETE FROM login_throttle WHERE key_hash = ?')->execute([hash('sha256', 'u:' . $userId)]);
}

/** "4 minutes" / "1 minute" style text for the lockout message. */
function lockout_message(int $seconds): string
{
    $minutes = (int) ceil($seconds / 60);
    return 'Too many failed login attempts. Please wait ' . $minutes . ' minute' . ($minutes === 1 ? '' : 's') . ' and try again.';
}

/* ---------- Post-login return path ---------- */

/** Remember the current GET page so login can send the user back to it. */
function remember_intended_url(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        return;
    }
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    if (BASE_URL !== '' && str_starts_with($uri, BASE_URL . '/')) {
        $uri = substr($uri, strlen(BASE_URL));
    }
    if (is_safe_internal_path($uri)) {
        $_SESSION['_intended_url'] = ltrim($uri, '/');
    }
}

/**
 * Pop the remembered page, or return $default. Only internal paths are returned,
 * and admin pages only when $allowAdmin (a student is never sent back to one).
 */
function take_intended_url(string $default, bool $allowAdmin): string
{
    $path = (string) ($_SESSION['_intended_url'] ?? '');
    unset($_SESSION['_intended_url']);
    if ($path === '' || !is_safe_internal_path('/' . $path)) {
        return $default;
    }
    if (!$allowAdmin && str_starts_with($path, 'admin/')) {
        return $default;
    }
    return $path;
}

/** True for paths like "/my-registrations.php?x=1"; false for "//evil.test" or "http://...". */
function is_safe_internal_path(string $path): bool
{
    return $path !== ''
        && $path[0] === '/'
        && !str_starts_with($path, '//')
        && strpbrk($path, "\\\r\n") === false
        && !preg_match('#^/[a-z][a-z0-9+.-]*:#i', $path);
}

/* ---------- Guards: call at the top of protected pages ---------- */

/** Any logged-in user. Guests are sent to the login page and returned afterwards. */
function require_login(): array
{
    if (!is_logged_in() || current_user() === null) {
        remember_intended_url();
        flash('info', 'Please log in to continue.');
        redirect('login.php');
    }
    return current_user();
}

/** Super admin or org admin. Everyone else is sent to the admin login with an error. */
function require_admin(): array
{
    if (!is_logged_in() || current_user() === null) {
        remember_intended_url();
        flash('error', 'Please log in with an admin account to open the admin panel.');
        redirect('admin/login.php');
    }
    if (!is_admin()) {
        flash('error', 'Your account does not have access to the admin panel.');
        redirect('admin/login.php');
    }
    return current_user();
}

/** Super admin only (organizations, categories, venues, users). */
function require_super_admin(): array
{
    $user = require_admin();
    if ($user['role'] !== 'super_admin') {
        abort(403, 'Only super admins can open this page.');
    }
    return $user;
}

/* ---------- Organization scoping for admin pages ---------- */

/**
 * Organization IDs the logged-in admin may manage, or null meaning "all"
 * (super admin). Org admins get the orgs assigned in org_admins (possibly empty).
 */
function admin_org_ids(): ?array
{
    static $ids = false;
    if ($ids !== false) {
        return $ids;
    }
    $user = current_user();
    if ($user === null || !in_array($user['role'], ADMIN_ROLES, true)) {
        return $ids = [];
    }
    if ($user['role'] === 'super_admin') {
        return $ids = null;
    }
    $stmt = db()->prepare('SELECT organization_id FROM org_admins WHERE user_id = ?');
    $stmt->execute([(int) $user['id']]);
    return $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/** Whether the logged-in admin may manage organization $orgId. */
function can_manage_org(int $orgId): bool
{
    $ids = admin_org_ids();
    return $ids === null || in_array($orgId, $ids, true);
}

/** Whether the logged-in admin may manage event $eventId. False if the event does not exist. */
function can_manage_event(int $eventId): bool
{
    $stmt = db()->prepare('SELECT organization_id FROM events WHERE id = ?');
    $stmt->execute([$eventId]);
    $orgId = $stmt->fetchColumn();
    return $orgId !== false && can_manage_org((int) $orgId);
}

/* ---------- Account field validation (register, profile, change password) ---------- */

/** Error message for an unacceptable password, or null when it is fine. */
function password_problem(string $password): ?string
{
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters.';
    }
    // password_hash() with bcrypt ignores anything past 72 bytes.
    if (strlen($password) > 72) {
        return 'Password must be 72 characters or fewer.';
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        return 'Password must contain at least one letter and one number.';
    }
    return null;
}

function full_name_problem(string $name): ?string
{
    $length = mb_strlen($name);
    if ($length === 0) {
        return 'Full name is required.';
    }
    if ($length < 2 || $length > 100) {
        return 'Full name must be 2 to 100 characters.';
    }
    if (!preg_match("/^[\p{L}][\p{L} .,'-]*$/u", $name)) {
        return 'Full name can only contain letters, spaces, periods, commas, hyphens and apostrophes.';
    }
    return null;
}

function course_section_problem(string $value): ?string
{
    $length = mb_strlen($value);
    if ($length === 0) {
        return 'Course and section is required.';
    }
    if ($length > 50) {
        return 'Course and section must be 50 characters or fewer.';
    }
    if (!preg_match('/^[\p{L}\d][\p{L}\d .\/-]*$/u', $value)) {
        return 'Use letters, numbers, spaces, hyphens, periods or slashes only (e.g., BSIT 3-1).';
    }
    return null;
}

/** Collapse repeated spaces in names and similar text fields. */
function normalize_spaces(string $value): string
{
    return preg_replace('/\s+/u', ' ', trim($value)) ?? '';
}

/**
 * Shared by login.php and admin/login.php. Checks the lockout, the credentials
 * and the account state. Returns ['user' => row] on success, otherwise
 * ['form_error' => string, 'errors' => field errors].
 */
function attempt_login(string $identifier, string $password, bool $adminOnly): array
{
    $fail = static fn (string $message, array $errors = []): array => ['form_error' => $message, 'errors' => $errors];

    $lockout = login_lockout_remaining();
    if ($lockout > 0) {
        return $fail(lockout_message($lockout));
    }

    $errors = [];
    if ($identifier === '') {
        $errors['identifier'] = 'Enter your email or student number.';
    }
    if ($password === '') {
        $errors['password'] = 'Enter your password.';
    }
    if ($errors) {
        return $fail('', $errors);
    }

    $user = find_user_for_login($identifier);
    $throttleKey = login_throttle_key($user, $identifier);
    // A locked account is refused before the password is checked, so guessing stops.
    $lockout = login_throttle_remaining($throttleKey);
    if ($lockout > 0) {
        return $fail(lockout_message($lockout));
    }
    if ($user === null || !password_verify($password, $user['password_hash'])) {
        record_login_failure();
        login_throttle_fail($throttleKey);
        $lockout = max(login_lockout_remaining(), login_throttle_remaining($throttleKey));
        return $fail($lockout > 0 ? lockout_message($lockout) : 'Invalid email or password.');
    }
    login_throttle_clear_user((int) $user['id']);
    // Account state is only revealed once the password is proven correct.
    if ((int) $user['is_active'] !== 1) {
        return $fail('This account has been deactivated. Contact a site administrator if you think this is a mistake.');
    }
    if ($adminOnly && !in_array($user['role'], ADMIN_ROLES, true)) {
        return $fail('This account does not have access to the admin panel. Students can log in on the main site.');
    }

    return ['user' => $user];
}

const STUDENT_NO_PATTERN = '/^\d{4}-\d{5}-[A-Z]{2}-\d$/';

/** Error for a student number (already uppercased), or null. Checks uniqueness, skipping $exceptUserId. */
function student_no_problem(string $studentNo, int $exceptUserId = 0): ?string
{
    if ($studentNo === '') {
        return 'Student number is required.';
    }
    if (!preg_match(STUDENT_NO_PATTERN, $studentNo)) {
        return 'Use the format 2024-12345-SP-0.';
    }
    $stmt = db()->prepare('SELECT 1 FROM users WHERE student_no = ? AND id <> ?');
    $stmt->execute([$studentNo, $exceptUserId]);
    return $stmt->fetchColumn() ? 'An account with this student number already exists.' : null;
}

/** Error for an email (already lowercased), or null. Checks uniqueness, skipping $exceptUserId. */
function email_problem(string $email, int $exceptUserId = 0): ?string
{
    if ($email === '') {
        return 'Email is required.';
    }
    if (strlen($email) > 150 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        return 'Enter a valid email address.';
    }
    $stmt = db()->prepare('SELECT 1 FROM users WHERE email = ? AND id <> ?');
    $stmt->execute([$email, $exceptUserId]);
    return $stmt->fetchColumn() ? 'An account with this email already exists.' : null;
}

/** A temporary password that meets password_problem(): 12 characters with letters and digits. */
function temporary_password(): string
{
    $letters = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
    $digits = '23456789';
    $all = $letters . $digits;
    $chars = [$letters[random_int(0, strlen($letters) - 1)], $digits[random_int(0, strlen($digits) - 1)]];
    for ($i = 0; $i < 10; $i++) {
        $chars[] = $all[random_int(0, strlen($all) - 1)];
    }
    shuffle($chars);
    return implode('', $chars);
}
