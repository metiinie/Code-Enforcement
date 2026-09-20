<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';

$req = \Illuminate\Http\Request::create('http://localhost:8000/locale/om?return_url=' . urlencode('/admin/users'), 'GET');

$returnUrl = $req->query('return_url');
echo "raw return_url: " . var_export($returnUrl, true) . PHP_EOL;

if (str_starts_with($returnUrl, 'http://') || str_starts_with($returnUrl, 'https://')) {
    $parsed = parse_url($returnUrl);
    $path = $parsed['path'] ?? '/admin';
    $query = isset($parsed['query']) ? '?' . $parsed['query'] : '';
    $returnUrl = $path . $query;
} elseif (! str_starts_with($returnUrl, '/')) {
    $returnUrl = '/admin';
}
echo "after check 1: " . var_export($returnUrl, true) . PHP_EOL;

if (str_starts_with($returnUrl, '/locale/')) {
    $returnUrl = '/admin';
}
echo "after check 2: " . var_export($returnUrl, true) . PHP_EOL;

$parsed = parse_url($returnUrl);
echo "parsed: " . var_export($parsed, true) . PHP_EOL;
$path = $parsed['path'] ?? '/admin';
$queryParams = [];
if (isset($parsed['query'])) {
    parse_str($parsed['query'], $queryParams);
}
$queryParams['locale'] = 'om';
$returnUrl = $path . '?' . http_build_query($queryParams);
echo "final returnUrl: " . var_export($returnUrl, true) . PHP_EOL;

$redir = redirect($returnUrl);
echo "redirect targetUrl: " . var_export($redir->getTargetUrl(), true) . PHP_EOL;
