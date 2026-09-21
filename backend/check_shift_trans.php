<?php

$files = [
    __DIR__ . '/app/Filament/Resources/ShiftResource.php',
    __DIR__ . '/app/Filament/Resources/ShiftAssignmentResource.php',
    __DIR__ . '/app/Filament/Resources/AttendanceResource.php',
    __DIR__ . '/app/Filament/Resources/ShiftSwapResource.php',
    __DIR__ . '/app/Filament/Resources/LeaveRequestResource.php',
    __DIR__ . '/app/Filament/Resources/ShiftReportResource.php',
];

$keys = [];
foreach ($files as $file) {
    $content = file_get_contents($file);
    preg_match_all("/__\(\s*'([^']+)'\s*\)/", $content, $matches1);
    preg_match_all('/__\(\s*"([^"]+)"\s*\)/', $content, $matches2);
    $found = array_merge($matches1[1], $matches2[1]);
    foreach ($found as $k) {
        $keys[$k] = true;
    }
}

$en = json_decode(file_get_contents(__DIR__ . '/lang/en.json'), true) ?: [];
$am = json_decode(file_get_contents(__DIR__ . '/lang/am.json'), true) ?: [];
$om = json_decode(file_get_contents(__DIR__ . '/lang/om.json'), true) ?: [];

$missingEn = [];
$missingAm = [];
$missingOm = [];

foreach (array_keys($keys) as $k) {
    if (!isset($en[$k])) $missingEn[] = $k;
    if (!isset($am[$k])) $missingAm[] = $k;
    if (!isset($om[$k])) $missingOm[] = $k;
}

echo "Total unique keys: " . count($keys) . "\n";
echo "Missing in en.json: " . count($missingEn) . "\n";
if ($missingEn) print_r($missingEn);
echo "Missing in am.json: " . count($missingAm) . "\n";
if ($missingAm) print_r($missingAm);
echo "Missing in om.json: " . count($missingOm) . "\n";
if ($missingOm) print_r($missingOm);
