<?php
/**
 * TrackIt - sign out
 * Only accepts a POST with a valid CSRF token so that another site
 * cannot log the user out with a simple link.
 */
require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

csrf_verify();
logout_user();
flash_set('success', 'You have been signed out.');
redirect('index.php');
