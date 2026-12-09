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
<div class="container auth">
    <div class="auth-card">
        <span class="error-code">Error <?= e($errorCode) ?></span>
        <h1><?= e($errorTitles[$errorCode]) ?></h1>
        <p class="muted"><?= e($errorMessage !== '' ? $errorMessage : $errorDefaults[$errorCode]) ?></p>
        <p class="cluster">
            <a class="btn btn-primary" href="<?= e(url('index.php')) ?>">Go to the home page</a>
            <a class="btn" href="<?= e(url('events.php')) ?>">Discover events</a>
        </p>
    </div>
</div>
<?php
require APP_ROOT . '/includes/footer.php';
