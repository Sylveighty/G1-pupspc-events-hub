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
<section class="error-page">
    <div class="container">
        <div class="card error-card">
            <div class="card-body">
                <span class="error-code"><?= e($errorCode) ?></span>
                <h1><?= e($errorTitles[$errorCode]) ?></h1>
                <p class="muted"><?= e($errorMessage !== '' ? $errorMessage : $errorDefaults[$errorCode]) ?></p>
                <div class="hero-actions">
                    <a class="btn btn-primary" href="<?= e(url('index.php')) ?>">Go to home page</a>
                    <a class="btn" href="<?= e(url('events.php')) ?>">Browse events</a>
                </div>
            </div>
        </div>
    </div>
</section>
<?php
require APP_ROOT . '/includes/footer.php';
