<?php // usage: php database/make_key.php
require __DIR__ . '/../api/lib.php';
$k = bin2hex(random_bytes(24));
run('INSERT INTO api_keys (label,key_hash) VALUES (?,?)', ['client', hash('sha256', $k)]);
echo "API key (shown once): $k\n";
