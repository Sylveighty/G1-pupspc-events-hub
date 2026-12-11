<?php
/**
 * Session status for the idle-timeout prompt in main.js.
 *   GET actions/session.php?peek=1  seconds left, without counting as activity
 *   GET actions/session.php         keeps the session alive
 */
define('SESSION_PEEK', ($_GET['peek'] ?? '') === '1');
require __DIR__ . '/../includes/bootstrap.php';

$remaining = 0;
if (is_logged_in()) {
    $remaining = max(0, SESSION_IDLE_TIMEOUT - (time() - (int) $_SESSION['_last_activity']));
}
json_response(['logged_in' => is_logged_in(), 'remaining' => $remaining]);
