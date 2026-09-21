<?php
$files = [
    'app/Filament/Resources/Employees/EmployeeResource.php',
    'app/Filament/Resources/Employees/Schemas/EmployeeForm.php',
    'app/Filament/Resources/Employees/Schemas/EmployeeInfolist.php',
    'app/Filament/Resources/Employees/Tables/EmployeesTable.php',
    'app/Filament/Resources/OfficerResource.php',
    'app/Filament/Resources/UniformInventoryResource.php',
    'app/Filament/Resources/UniformDistributionResource.php',
    'app/Filament/Pages/EmployeeReports.php'
];

foreach ($files as $file) {
    if (!file_exists($file)) continue;
    $content = file_get_contents($file);
    
    // Replace ->label('...')
    $content = preg_replace("/->label\('([^']+)'\)/", "->label(__('$1'))", $content);
    $content = preg_replace("/->label\(\"([^\"]+)\"\)/", "->label(__(\"$1\"))", $content);
    
    // Replace ->default('...')
    // Be careful, only if it's a translatable string (has spaces or uppercase)
    // Actually, default is usually a value, not a label, except in a few cases. Let's skip ->default.
    
    // Replace ->placeholder('...')
    $content = preg_replace("/->placeholder\('([^']+)'\)/", "->placeholder(__('$1'))", $content);
    
    // Replace Section::make('...')
    $content = preg_replace("/Section::make\('([^']+)'\)/", "Section::make(__('$1'))", $content);
    
    // Replace Tabs::make('...')
    $content = preg_replace("/Tabs::make\('([^']+)'\)/", "Tabs::make(__('$1'))", $content);
    
    // Replace Tab::make('...')
    $content = preg_replace("/Tab::make\('([^']+)'\)/", "Tab::make(__('$1'))", $content);

    // Replace ->options([ 'key' => 'Value' ])
    // Match => 'Some String' where string has spaces or Capital letters
    $content = preg_replace("/=>\s*'([^']*?[A-Z ][^']*?)'/", "=> __('$1')", $content);

    // Replace return __('...') if they were double translated in previous runs
    $content = str_replace("__(__('", "__('", $content);
    $content = str_replace("')))", "'))", $content);
    
    file_put_contents($file, $content);
    echo "Updated $file\n";
}
