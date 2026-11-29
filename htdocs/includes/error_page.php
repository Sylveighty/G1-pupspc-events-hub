<?php
/**
 * Friendly error page. Rendered by abort(); expects $errorCode and $errorMessage.
 */
$errorTitles = [
    400 => 'Bad request',
    403 => 'Access denied',
    404 => 'Page not found',
    500 => 'Something went wrong',
];
$errorDefaults = [
    400 => 'The request could not be understood. Go back and try again.',
    403 => 'You do not have permission to view this page. If you think this is a mistake, log in with the right account.',
    404 => 'The page you are looking for does not exist or may have been moved.',
    500 => 'An unexpected error happened on our side. Please try again in a moment.',
];
$pageTitle = $errorTitles[$errorCode];
$activeNav = '';
require APP_ROOT . '/includes/header.php';
?>
<h1><?= e($errorCode) ?>: <?= e($errorTitles[$errorCode]) ?></h1>
<p><?= e($errorMessage !== '' ? $errorMessage : $errorDefaults[$errorCode]) ?></p>
<p><a href="<?= e(url('index.php')) ?>">Go to the home page</a> or <a href="<?= e(url('events.php')) ?>">browse events</a>.</p>
<?php
require APP_ROOT . '/includes/footer.php';
