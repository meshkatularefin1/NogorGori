<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

// Logout only via POST with a valid CSRF token (prevents forced logouts via links).
if (is_post() && csrf_valid()) {
    logout_user();
    session_start();
    flash('success', 'You have been signed out.');
}

redirect('index.php');
