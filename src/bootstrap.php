<?php
declare(strict_types=1);
define('BASE_PATH', dirname(__DIR__));

$cfgFile = BASE_PATH . '/config/config.php';
if (!is_file($cfgFile)) {
    http_response_code(500);
    exit('config/config.php belum dibuat. Salin dari config.sample.php.');
}
require BASE_PATH . '/src/helpers.php';
$GLOBALS['cfg'] = require $cfgFile;
date_default_timezone_set((string)cfg('timezone', 'Asia/Jakarta'));

require BASE_PATH . '/src/db.php';
require BASE_PATH . '/src/auth.php';
require BASE_PATH . '/src/ojs.php';
require BASE_PATH . '/src/sync.php';
require BASE_PATH . '/src/mailer.php';
require BASE_PATH . '/src/pdf.php';
