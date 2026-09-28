<?php

$start = microtime(true);
$pdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=callcenter', 'root', '1832');
$t1 = microtime(true);
echo "Raw PDO connect 1: " . round(($t1 - $start) * 1000, 2) . "ms\n";

$start2 = microtime(true);
$pdo2 = new PDO('mysql:host=127.0.0.1;port=3306;dbname=callcenter', 'root', '1832');
$t2 = microtime(true);
echo "Raw PDO connect 2: " . round(($t2 - $start2) * 1000, 2) . "ms\n";

$startQ = microtime(true);
for ($i = 0; $i < 10; $i++) {
    $stmt = $pdo->query('SELECT * FROM users LIMIT 1');
    $stmt->fetchAll();
}
$tQ = microtime(true);
echo "10 queries in same connection: " . round(($tQ - $startQ) * 1000, 2) . "ms (avg: " . round((($tQ - $startQ) * 100), 2) . "ms)\n";
