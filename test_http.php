<?php

$endpoints = [
    'http://127.0.0.1:8000/api/v1/health',
    'http://127.0.0.1:8000/api/v1/portal/meta',
    'http://127.0.0.1:8000/api/v1/portal/announcements',
    'http://127.0.0.1:8000/api/v1/portal/faqs',
    'http://127.0.0.1:8000/admin/login',
];

echo "=== TESTING LOCAL ENDPOINTS ===\n";
foreach ($endpoints as $url) {
    $start = microtime(true);
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    $duration = (microtime(true) - $start) * 1000;
    curl_close($ch);
    
    echo sprintf("%-50s | HTTP: %d | Time: %6.1fms %s\n", $url, $code, $duration, $err ? "Error: $err" : "");
}
