<?php
// Dijalankan dari cron cPanel, mis. sekali per jam:
//   /usr/local/bin/php /home/CPUSER/dikflow/cron/sync.php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
require dirname(__DIR__) . '/src/bootstrap.php';
$r = sync_run('cron');
echo date('c') . ' ' . ($r['ok'] ? 'OK' : 'GAGAL') . ' ' . $r['message'] . PHP_EOL;
