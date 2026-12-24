<?php
// Alternatif via SSH/terminal: php bin/buat-admin.php "Nama" email@domain.com "kata-sandi-panjang"
if (PHP_SAPI !== 'cli') exit('CLI only');
require dirname(__DIR__) . '/src/bootstrap.php';
[$_, $name, $email, $pass] = $argv + [null, null, null, null];
if (!$name || !$email || strlen((string)$pass) < 10) exit("Pemakaian: php bin/buat-admin.php \"Nama\" email \"sandi>=10 karakter\"\n");
q('INSERT INTO admins (name,email,password_hash,role,created_at) VALUES (?,?,?,?,?)', [$name, strtolower($email), password_hash($pass, PASSWORD_DEFAULT), 'admin', now()]);
echo "Admin dibuat.\n";
