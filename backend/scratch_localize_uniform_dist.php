<?php
$file = 'app/Filament/Resources/UniformDistributionResource.php';

$replacements = [
    "'Distribution Details'" => "__('Distribution Details')",
    "'Employee'" => "__('Employee')",
    "'Item Type'" => "__('Item Type')",
    "'Shirt'" => "__('Shirt')",
    "'Pant'" => "__('Pant')",
    "'Jacket'" => "__('Jacket')",
    "'Rain Coat'" => "__('Rain Coat')",
    "'T-Shirt'" => "__('T-Shirt')",
    "'Hat'" => "__('Hat')",
    "'Shoe Casual'" => "__('Shoe Casual')",
    "'Shoe Leather'" => "__('Shoe Leather')",
    "'Size'" => "__('Size')",
    "'Quantity'" => "__('Quantity')",
    "'Distribution Date'" => "__('Distribution Date')",
    "'Distribution Type'" => "__('Distribution Type')",
    "'New Issue'" => "__('New Issue')",
    "'Replacement'" => "__('Replacement')",
    "'Additional'" => "__('Additional')",
    "'Reason'" => "__('Reason')",
    "'Issued By'" => "__('Issued By')",
    "'Notes'" => "__('Notes')",
    "'Emp ID'" => "__('Emp ID')",
    "'Item'" => "__('Item')",
    "'Qty'" => "__('Qty')",
    "'Date'" => "__('Date')",
    "'Type'" => "__('Type')",
    "'New'" => "__('New')",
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
