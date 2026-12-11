<?php
declare(strict_types=1);

/** Escape a value for HTML output, including inside attributes. */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build a site URL from a path relative to htdocs/, e.g. url('events.php?page=2'). */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/**
 * URL of a bundled CSS or JS file with its modification time appended, so
 * browsers fetch the new copy as soon as an updated file is uploaded.
 */
function asset_url(string $path): string
{
    $mtime = @filemtime(APP_ROOT . '/' . ltrim($path, '/'));
    return url($path) . ($mtime ? '?v=' . $mtime : '');
}

/** Redirect to a path inside the site and stop. Only internal paths are accepted. */
function redirect(string $path): void
{
    header('Location: ' . url($path), true, 303);
    exit;
}

/**
 * Whether main.js sent this request and wants a JSON answer instead of a
 * redirect. Every page still works without it, through the normal POST.
 */
function wants_json(): bool
{
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
}

/** Send a JSON answer and stop. */
function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Render a template file to a string with the given variables, e.g. one table
 * row to send back in a JSON answer.
 */
function render_partial(string $file, array $vars): string
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require APP_ROOT . '/' . ltrim($file, '/');
    return (string) ob_get_clean();
}

/**
 * Inline script for <head>: marks JavaScript as available and applies the saved
 * theme (light, dark, or auto from the device) before the page is drawn, so the
 * page never flashes in the wrong theme. main.js runs the switch itself.
 */
function head_boot_script(): string
{
    $nonce = CSP_NONCE;
    return <<<HTML
        <script nonce="{$nonce}">(function(){var d=document.documentElement,t='auto';d.className=d.className.replace('no-js','js');try{t=localStorage.getItem('theme')||'auto';}catch(e){}if(t!=='light'&&t!=='dark'){t=window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';}d.setAttribute('data-theme',t);})();</script>
        HTML;
}

/**
 * Data attributes for <body> that main.js reads: the site base path, and for a
 * signed-in user the idle timeout and an opaque per-user key (the service
 * worker drops cached tickets when it changes).
 */
function body_data_attrs(): string
{
    $attrs = ' data-base="' . e(url('')) . '"';
    if (is_logged_in()) {
        $attrs .= ' data-user="' . e(substr(hash('sha256', 'eeh-user-' . $_SESSION['user_id']), 0, 16)) . '"'
            . ' data-idle-timeout="' . (int) SESSION_IDLE_TIMEOUT . '"';
    }
    return $attrs;
}

/**
 * Stop and show the friendly error page, e.g. abort(403) or abort(404, 'That event does not exist.').
 */
function abort(int $code, string $message = ''): void
{
    if (!in_array($code, [400, 403, 404, 500], true)) {
        $code = 500;
    }
    if (wants_json()) {
        json_response(['ok' => false, 'message' => $message !== '' ? $message : 'The request could not be completed.'], $code);
    }
    http_response_code($code);
    $errorCode = $code;
    $errorMessage = $message;
    require APP_ROOT . '/includes/error_page.php';
    exit;
}

/**
 * The site's home organization: the first active org by ID (EXPLICIT in the seed).
 * Returns null when no organization is active.
 */
function default_org(): ?array
{
    static $org = false;
    if ($org === false) {
        $row = db()->query(
            'SELECT id, acronym, full_name, slug, course_college, description, logo_path
             FROM organizations WHERE is_active = 1 ORDER BY id LIMIT 1'
        )->fetch();
        $org = $row ?: null;
    }
    return $org;
}

/** Number of active organizations. Multi-org UI (org badges, org filter, Organizations link) needs 2+. */
function active_org_count(): int
{
    static $count = null;
    if ($count === null) {
        $count = (int) db()->query('SELECT COUNT(*) FROM organizations WHERE is_active = 1')->fetchColumn();
    }
    return $count;
}

/** The two header lines: APP_NAME split at its first space, e.g. ['PUPSPC', 'Events Hub']. */
function brand_lines(): array
{
    $parts = explode(' ', trim(APP_NAME), 2);
    return [$parts[0], $parts[1] ?? ''];
}

/** Path of the logo shown in the layouts: the home org's uploaded logo, else the bundled one. */
function brand_logo(?array $org): string
{
    return !empty($org['logo_path']) ? (string) $org['logo_path'] : 'assets/img/logo-mark.png';
}

/**
 * Image for an event card or page: the uploaded banner, otherwise bundled
 * artwork picked by category name.
 */
function event_image(array $event): string
{
    if (!empty($event['banner_path'])) {
        return (string) $event['banner_path'];
    }
    return event_art($event);
}

/**
 * Image for the smaller event cards (Discover, lists): the cropped copy of the
 * banner if the officer made one, otherwise the same image as event_image().
 */
function event_card_image(array $event): string
{
    if (!empty($event['banner_card_path'])) {
        return (string) $event['banner_card_path'];
    }
    return event_image($event);
}

/** The built-in category art, used when an event has no banner of its own. */
function event_art(array $event): string
{
    return stripos((string) ($event['category'] ?? ''), 'seminar') !== false
        ? 'assets/img/art-seminar.webp'
        : 'assets/img/art-workshop.webp';
}

/**
 * data-fallback attribute for an event's <img>: main.js swaps to the category
 * art if the uploaded banner fails to load. Empty when there is no banner.
 */
function event_image_fallback(array $event): string
{
    if (empty($event['banner_path'])) {
        return '';
    }
    return ' data-fallback="' . e(url(event_art($event))) . '"';
}

/** aria-current attribute for the nav item matching the current page. */
function nav_current(string $item, string $active): string
{
    return $item === $active ? ' aria-current="page"' : '';
}

function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    // Hosts behind a proxy or load balancer report the original scheme here.
    return strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

/**
 * Queue a message for the next page shown (Post/Redirect/Get).
 * $type is 'success', 'error' or 'info'.
 */
function flash(string $type, string $message): void
{
    if (!in_array($type, ['success', 'error', 'info'], true)) {
        $type = 'info';
    }
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

/** Return all queued flash messages and clear them. Escape each message with e() when printing. */
function flashes(): array
{
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $messages;
}

/**
 * Save submitted form values before redirecting back to a form with errors.
 * Password fields and the CSRF token are never saved.
 */
function remember_input(array $input): void
{
    foreach (array_keys($input) as $key) {
        if ($key === 'csrf_token' || stripos((string) $key, 'password') !== false) {
            unset($input[$key]);
        }
    }
    $_SESSION['_old_input'] = $input;
}

/** Input saved by remember_input() on the previous request. Read once per request by bootstrap. */
function old_input(): array
{
    static $saved = null;
    if ($saved === null) {
        $saved = $_SESSION['_old_input'] ?? [];
        unset($_SESSION['_old_input']);
    }
    return $saved;
}

/**
 * Previously entered value for a form field: the current POST if the form was
 * re-rendered, otherwise the input saved before a redirect. Escape with e().
 */
function old(string $key, string $default = ''): string
{
    if (stripos($key, 'password') !== false) {
        return '';
    }
    if (isset($_POST[$key]) && is_scalar($_POST[$key])) {
        return (string) $_POST[$key];
    }
    $saved = old_input();
    if (isset($saved[$key]) && is_scalar($saved[$key])) {
        return (string) $saved[$key];
    }
    return $default;
}

/* ---------- Form error display ---------- */

/** CSS class list for an input, adding is-invalid when $field has an error. */
function input_class(array $errors, string $field, string $base = 'input'): string
{
    return isset($errors[$field]) ? $base . ' is-invalid' : $base;
}

/** aria attributes linking an invalid input to its error message. */
function error_attrs(array $errors, string $field): string
{
    return isset($errors[$field])
        ? ' aria-invalid="true" aria-describedby="' . e($field) . '-error"'
        : '';
}

/** The field-level error message for $field, or an empty string. */
function field_error(array $errors, string $field): string
{
    return isset($errors[$field])
        ? '<p class="field-error" id="' . e($field) . '-error">' . e($errors[$field]) . '</p>'
        : '';
}

/** A trimmed string from $_POST; arrays and missing keys become ''. */
function post_string(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

/** A raw (untrimmed) string from $_POST, for passwords. */
function post_raw(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? $value : '';
}

/* ---------- Request values ---------- */

/** A positive integer from $_GET or $_POST, or null when missing or invalid. */
function int_param(array $source, string $key): ?int
{
    $value = $source[$key] ?? null;
    if (!is_string($value) && !is_int($value)) {
        return null;
    }
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? null : $id;
}

/** A trimmed string from $_GET (for search and filters). */
function query_string(string $key): string
{
    $value = $_GET[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

/* ---------- Pagination ---------- */

/**
 * Page numbers for a list. Returns ['page', 'pages', 'offset', 'per_page', 'total'].
 * The page comes from $_GET['page'] and is clamped to the valid range.
 */
function paginate(int $total, int $perPage): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min($pages, int_param($_GET, 'page') ?? 1);
    return [
        'page'     => $page,
        'pages'    => $pages,
        'offset'   => ($page - 1) * $perPage,
        'per_page' => $perPage,
        'total'    => $total,
    ];
}

/** URL of the current page with $changes applied to its query string. */
function current_url_with(array $changes): string
{
    $query = array_merge(array_filter($_GET, 'is_string'), $changes);
    $query = array_filter($query, static fn ($v) => $v !== '' && $v !== null);
    $path = strtok((string) ($_SERVER['REQUEST_URI'] ?? ''), '?');
    return $path . ($query ? '?' . http_build_query($query) : '');
}

/** Pagination links for the result of paginate(). Prints nothing when there is one page. */
function pagination_links(array $p): string
{
    if ($p['pages'] <= 1) {
        return '';
    }
    $html = '<nav class="pagination" aria-label="Pages">';
    $html .= $p['page'] > 1
        ? '<a href="' . e(current_url_with(['page' => $p['page'] - 1])) . '" rel="prev">Prev</a>'
        : '<span class="is-disabled">Prev</span>';
    for ($i = 1; $i <= $p['pages']; $i++) {
        // Show the first, last and nearby pages; collapse the rest.
        if ($i !== 1 && $i !== $p['pages'] && abs($i - $p['page']) > 2) {
            if ($i === 2 || $i === $p['pages'] - 1) {
                $html .= '<span class="is-disabled">&hellip;</span>';
            }
            continue;
        }
        $html .= $i === $p['page']
            ? '<span aria-current="page">' . $i . '</span>'
            : '<a href="' . e(current_url_with(['page' => $i])) . '">' . $i . '</a>';
    }
    $html .= $p['page'] < $p['pages']
        ? '<a href="' . e(current_url_with(['page' => $p['page'] + 1])) . '" rel="next">Next</a>'
        : '<span class="is-disabled">Next</span>';
    return $html . '</nav>';
}

/** "Showing 11 to 20 of 34" line for a paginated list. */
function pagination_summary(array $p, string $noun): string
{
    if ($p['total'] === 0) {
        return '';
    }
    $from = $p['offset'] + 1;
    $to = min($p['total'], $p['offset'] + $p['per_page']);
    return 'Showing ' . $from . ' to ' . $to . ' of ' . $p['total'] . ' ' . $noun;
}

/* ---------- Dates ---------- */

/** Parse an <input type="datetime-local"> value. Returns 'Y-m-d H:i:s' or null when invalid. */
function parse_datetime_local(string $value): ?string
{
    $dt = DateTime::createFromFormat('!Y-m-d\TH:i', $value);
    if ($dt === false || $dt->format('Y-m-d\TH:i') !== $value) {
        return null;
    }
    return $dt->format('Y-m-d H:i:s');
}

/** A database DATETIME as an <input type="datetime-local"> value. */
function to_datetime_local(?string $value): string
{
    return $value ? date('Y-m-d\TH:i', strtotime($value)) : '';
}

/** Display format used across the site, e.g. "Mar 5, 2027, 1:00 PM". */
function format_datetime(string $value): string
{
    return date('M j, Y, g:i A', strtotime($value));
}
