<?php
$files = [
    'app/Filament/Resources/Employees/EmployeeResource.php',
    'app/Filament/Resources/Employees/Schemas/EmployeeForm.php',
    'app/Filament/Resources/Employees/Schemas/EmployeeInfolist.php',
    'app/Filament/Resources/Employees/Tables/EmployeesTable.php',
];
foreach ($files as $file) {
    if (!file_exists($file)) continue;
    $content = file_get_contents($file);
    $content = str_replace("__(__('", "__('", $content);
    $content = str_replace("')))", "'))", $content);
    file_put_contents($file, $content);
    echo "Fixed $file\n";
}
