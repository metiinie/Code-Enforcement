<?php
$file = 'app/Filament/Resources/UniformInventoryResource.php';

$replacements = [
    "'Item Details'" => "__('Item Details')",
    "'Item Name (English)'" => "__('Item Name (English)')",
    "'Item Name (አማርኛ)'" => "__('Item Name (Amharic)')",
    "'Category'" => "__('Category')",
    "'Uniform Top / Shirt'" => "__('Uniform Top / Shirt')",
    "'Uniform Pants / Skirt'" => "__('Uniform Pants / Skirt')",
    "'Footwear'" => "__('Footwear')",
    "'Headgear / Cap'" => "__('Headgear / Cap')",
    "'Belts & Accessories'" => "__('Belts & Accessories')",
    "'Winter Gear'" => "__('Winter Gear')",
    "'Protective Equipment'" => "__('Protective Equipment')",
    "'Other'" => "__('Other')",
    "'Size'" => "__('Size')",
    "'e.g. M, L, XL, 42'" => "__('e.g. M, L, XL, 42')",
    "'Quantity in Stock'" => "__('Quantity in Stock')",
    "'Minimum Stock Level'" => "__('Minimum Stock Level')",
    "'Unit'" => "__('Unit')",
    "'Storage Location'" => "__('Storage Location')",
    "'Supplier'" => "__('Supplier')",
    "'Unit Cost (ETB)'" => "__('Unit Cost (ETB)')",
    "'Item Active / Available'" => "__('Item Active / Available')",
    "'Notes'" => "__('Notes')",
    "'Item'" => "__('Item')",
    "'In Stock'" => "__('In Stock')",
    "'Min Stock'" => "__('Min Stock')",
    "'Low Stock'" => "__('Low Stock')",
    "'Location'" => "__('Location')",
    "'Active'" => "__('Active')",
    "'Uniform Top'" => "__('Uniform Top')",
    "'Uniform Bottom'" => "__('Uniform Bottom')",
    "'Headgear'" => "__('Headgear')",
    "'Accessories'" => "__('Accessories')"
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
