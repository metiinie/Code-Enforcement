<?php

$langFiles = ['am.json', 'en.json', 'om.json'];
$langDir = __DIR__ . '/lang/';

$targetFiles = [
    __DIR__ . '/app/Filament/Resources/QuarterlyReportResource.php',
    __DIR__ . '/app/Filament/Resources/UserResource.php',
    __DIR__ . '/app/Filament/Resources/Announcements/Schemas/AnnouncementForm.php',
    __DIR__ . '/app/Filament/Resources/Announcements/Tables/AnnouncementsTable.php',
    __DIR__ . '/app/Filament/Pages/ManageSettings.php',
    __DIR__ . '/resources/views/filament/pages/manage-settings.blade.php',
];

$allKeys = [];

// Extract keys
foreach ($targetFiles as $file) {
    if (!file_exists($file)) continue;
    
    $content = file_get_contents($file);
    preg_match_all("/__\(\s*'([^']+)'\s*\)/", $content, $matches);
    
    if (!empty($matches[1])) {
        foreach ($matches[1] as $key) {
            $allKeys[$key] = true;
        }
    }
}

// Add keys to lang files
$keysAddedTotal = [];

foreach ($langFiles as $langFile) {
    $path = $langDir . $langFile;
    if (file_exists($path)) {
        $json = json_decode(file_get_contents($path), true) ?? [];
    } else {
        $json = [];
    }
    
    $added = 0;
    foreach (array_keys($allKeys) as $key) {
        if (!array_key_exists($key, $json)) {
            $json[$key] = ($langFile === 'en.json') ? $key : '';
            $added++;
        }
    }
    
    if ($added > 0) {
        // Sort keys alphabetically for neatness
        ksort($json);
        file_put_contents($path, json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
    $keysAddedTotal[$langFile] = $added;
}

echo "Extracted " . count($allKeys) . " unique keys.\n";
foreach ($keysAddedTotal as $file => $count) {
    echo "Added $count new keys to $file\n";
}
