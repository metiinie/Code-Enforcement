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
    // Fix __('Something')), to __('Something'),
    $content = preg_replace("/__\('([^']+)'\)\)/", "__('$1')", $content);
    file_put_contents($file, $content);
    echo "Fixed $file\n";
}
