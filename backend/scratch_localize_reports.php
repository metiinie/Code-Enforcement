<?php
$file = 'app/Filament/Pages/EmployeeReports.php';

$replacements = [
    "'Ad hoc filters'" => "__('Ad hoc filters')",
    "'Group by'" => "__('Group by')",
    "'Sub City'" => "__('Sub City')",
    "'Woreda'" => "__('Woreda')",
    "'Status'" => "__('Status')",
    "'Active'" => "__('Active')",
    "'Suspended'" => "__('Suspended')",
    "'On Leave'" => "__('On Leave')",
    "'Retired'" => "__('Retired')",
    "'Terminated'" => "__('Terminated')",
    "'All statuses'" => "__('All statuses')",
    "'Employee Type'" => "__('Employee Type')",
    "'Para Military Officer'" => "__('Para Military Officer')",
    "'Civil Employee'" => "__('Civil Employee')",
    "'District Para Military'" => "__('District Para Military')",
    "'All types'" => "__('All types')",
    "'Job Position'" => "__('Job Position')",
    "'All positions'" => "__('All positions')",
    "'Total'" => "__('Total')",
    "'Shirt'" => "__('Shirt')",
    "'Pant'" => "__('Pant')",
    "'Casual Shoe'" => "__('Casual Shoe')",
    "'Leather Shoe'" => "__('Leather Shoe')",
    "'Hat'" => "__('Hat')",
    "'Cloth'" => "__('Cloth')",
    "'Rain Cloth'" => "__('Rain Cloth')",
    "'Jacket'" => "__('Jacket')",
    "'T-Shirt'" => "__('T-Shirt')",
    "'No'" => "__('No')",
    "'Group'" => "__('Group')",
    "'Employees'" => "__('Employees')",
    "' Total'" => " ' ' . __('Total')"
];

if (file_exists($file)) {
    $content = file_get_contents($file);
    foreach ($replacements as $search => $replace) {
        $content = str_replace($search, $replace, $content);
    }
    file_put_contents($file, $content);
    echo "Updated $file\n";
} else {
    echo "File not found: $file\n";
}
