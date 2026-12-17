<?php
/**
 * TrackIt - bootstrap
 * Every page starts by requiring this one file so that the
 * configuration, database connection and helper functions are
 * always available in the same order.
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
