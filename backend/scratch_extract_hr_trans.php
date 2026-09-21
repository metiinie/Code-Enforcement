<?php
$directories = [
    'app/Filament/Resources/Departments',
    'app/Filament/Resources/Employees',
    'app/Filament/Resources/Officers',
    'app/Filament/Resources/UniformInventories',
    'app/Filament/Resources/UniformDistributions',
    'app/Filament/Resources/DepartmentResource.php',
    'app/Filament/Resources/OfficerResource.php',
    'app/Filament/Resources/UniformInventoryResource.php',
    'app/Filament/Resources/UniformDistributionResource.php',
    'app/Filament/Pages/EmployeeProfilePage.php',
    'app/Filament/Pages/EmployeeReports.php',
    'resources/views/filament/pages/employee-profile.blade.php',
    'resources/views/filament/pages/employee-reports.blade.php',
];

$allKeys = [];

function extractTranslations($path, &$allKeys) {
    if (is_file($path)) {
        $content = file_get_contents($path);
        // Match __('string') or __("string")
        preg_match_all('/__\(\s*[\'"]([^\'"]+)[\'"]\s*\)/', $content, $matches);
        if (!empty($matches[1])) {
            foreach ($matches[1] as $key) {
                $allKeys[$key] = true;
            }
        }
    } elseif (is_dir($path)) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path));
        foreach ($files as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $content = file_get_contents($file->getRealPath());
                preg_match_all('/__\(\s*[\'"]([^\'"]+)[\'"]\s*\)/', $content, $matches);
                if (!empty($matches[1])) {
                    foreach ($matches[1] as $key) {
                        $allKeys[$key] = true;
                    }
                }
            }
        }
    }
}

foreach ($directories as $dir) {
    if (file_exists($dir)) {
        extractTranslations($dir, $allKeys);
    }
}

$keys = array_keys($allKeys);
$langs = ['en.json', 'am.json', 'om.json'];
$updates = 0;

foreach ($langs as $lang) {
    $langPath = 'lang/' . $lang;
    $existing = [];
    if (file_exists($langPath)) {
        $existing = json_decode(file_get_contents($langPath), true) ?: [];
    }
    
    $added = 0;
    foreach ($keys as $key) {
        if (!isset($existing[$key])) {
            // Basic English to Amharic/Oromo empty mapping, or keep English as fallback
            $existing[$key] = ($lang === 'en.json') ? $key : '';
            $added++;
            $updates++;
        }
    }
    
    if ($added > 0) {
        ksort($existing);
        file_put_contents($langPath, json_encode($existing, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        echo "Added $added missing keys to $lang\n";
    } else {
        echo "No missing keys for $lang\n";
    }
}

echo "Total updates across all files: $updates\n";
