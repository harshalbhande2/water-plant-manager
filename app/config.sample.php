<?php
// ===== Plant Manager settings — edit these 4 lines with your cPanel MySQL details =====
define('DB_HOST', 'localhost');
define('DB_NAME', 'cpaneluser_plant');   // database name from cPanel > MySQL Databases
define('DB_USER', 'cpaneluser_plantuser'); // database user
define('DB_PASS', 'your-db-password');           // database user's password

// Leave these as they are
define('DB_DRIVER', getenv('PM_DRIVER') ?: 'mysql'); // 'mysql' on cPanel
define('SQLITE_FILE', __DIR__ . '/test.sqlite');      // only used for local testing
date_default_timezone_set('Asia/Kolkata');
