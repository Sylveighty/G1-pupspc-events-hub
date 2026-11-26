<?php
declare(strict_types=1);

/** The per-session CSRF token, created on first use. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Hidden input to place inside every POST form. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Call at the start of every POST handler. Stops the request unless it is a
 * POST carrying the session's token.
 */
function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    $valid = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
        && is_string($sent)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $sent);

    if (!$valid) {
        abort(403, 'This form has expired or is invalid. Go back, reload the page and try again.');
    }
}
