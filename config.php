<?php
/**
 * TrackIt - application configuration
 * ---------------------------------------------------------------
 * Values match a default XAMPP install (MariaDB/MySQL user "root", no
 * password). Change DB_PASS if you set a MySQL password.
 */
declare(strict_types=1);

const DB_HOST = 'localhost';
const DB_NAME = 'trackit';
const DB_USER = 'root';
const DB_PASS = '';
const DB_CHARSET = 'utf8mb4';

const APP_NAME    = 'TrackIt';
const APP_TAGLINE = 'Know where your parcel is.';
const SUPPORT_PHONE = '+254 700 123 456';

/* Development settings: show errors on screen while building.
   Set display_errors to '0' before putting the site online. */
ini_set('display_errors', '1');
error_reporting(E_ALL);
date_default_timezone_set('Africa/Nairobi');

/* -------------------------------------------------------------
   Session hardening.
   - httponly  : JavaScript cannot read the session cookie (blocks XSS theft)
   - samesite  : the cookie is not sent on cross-site requests (blocks CSRF)
   - lifetime 0: the cookie dies when the browser closes
   ------------------------------------------------------------- */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('trackit_session');
    session_start();
}
