<?php
// ============================================================
// config/app.php
// Application-wide configuration and constants
// ============================================================

define('APP_NAME',    'Volunteer Scheduling Tracker');
define('APP_VERSION', '1.0.0');

// Set this to your local server path, e.g.:
// 'http://localhost/volunteer_tracker/'
define('BASE_URL', 'http://localhost/volunteer_tracker/');

// Timezone
date_default_timezone_set('Asia/Manila');

// Error reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>
