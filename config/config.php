<?php
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_USER', 'root');
define('DB_PASS', 'root');
define('DB_NAME', 'faune_flore_guyane');

define('SMTP_HOST', '127.0.0.1');
define('SMTP_PORT', 1025);
define('SMTP_FROM', 'noreply@faune-guyane.local');

if (file_exists(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}
