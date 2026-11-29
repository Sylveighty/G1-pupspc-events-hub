<?php
require __DIR__ . '/../includes/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    end_session();
    flash('success', 'You have been logged out of the admin panel.');
    redirect('admin/login.php');
}

// Logging out changes state, so a plain visit goes back to the dashboard,
// which has the POST logout button in its top bar.
redirect(is_admin() ? 'admin/index.php' : 'admin/login.php');
