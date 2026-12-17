<?php
/**
 * TrackIt - database connection
 * ---------------------------------------------------------------
 * db() returns one shared PDO connection (created on first use).
 * PDO with prepared statements is used everywhere so that user
 * input is never pasted into SQL.
 */
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        exit('Database connection failed. Start MySQL in the XAMPP control panel '
            . 'and import database/trackit.sql through phpMyAdmin.');
    }

    return $pdo;
}
