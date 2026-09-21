<?php
$files = [
    'app/Filament/Resources/Employees/EmployeeResource.php',
    'app/Filament/Resources/Employees/Schemas/EmployeeForm.php',
    'app/Filament/Resources/Employees/Schemas/EmployeeInfolist.php',
    'app/Filament/Resources/Employees/Tables/EmployeesTable.php',
];

$replacements = [
    "'Employee Information'" => "__('Employee Information')",
    "'Personal Information'" => "__('Personal Information')",
    "'Name in Amharic'" => "__('Name in Amharic')",
    "'First Name (አማርኛ)'" => "__('First Name (Amharic)')",
    "'Last Name (አማርኛ)'" => "__('Last Name (Amharic)')",
    "'Name in English'" => "__('Name in English')",
    "'First Name (English)'" => "__('First Name (English)')",
    "'Last Name (English)'" => "__('Last Name (English)')",
    "'Basic Information'" => "__('Basic Information')",
    "'Male (ወንድ)'" => "__('Male')",
    "'Female (ሴት)'" => "__('Female')",
    "'Contact Information'" => "__('Contact Information')",
    "'Identification'" => "__('Identification')",
    "'National ID / Driver License'" => "__('National ID / Driver License')",
    "'National ID'" => "__('National ID')",
    "'Ethio Coder ID'" => "__('Ethio Coder ID')",
    "'Location'" => "__('Location')",
    "'Sub City (ክፍለ ከተማ)'" => "__('Sub City')",
    "'Sub City'" => "__('Sub City')",
    "'Woreda (ወረዳ)'" => "__('Woreda')",
    "'Woreda'" => "__('Woreda')",
    "'Kebele (ቀበሌ)'" => "__('Kebele')",
    "'Kebele'" => "__('Kebele')",
    "'House Number (የቤት ቁጥር)'" => "__('House Number')",
    "'House Number'" => "__('House Number')",
    "'Employment'" => "__('Employment')",
    "'Employee ID (የሰራተኛ መለያ)'" => "__('Employee ID')",
    "'Employee ID'" => "__('Employee ID')",
    "'Position (የስራ መደብ)'" => "__('Position')",
    "'Position'" => "__('Position')",
    "'Officer'" => "__('Officer')",
    "'Senior Officer'" => "__('Senior Officer')",
    "'Supervisor'" => "__('Supervisor')",
    "'Manager'" => "__('Manager')",
    "'Director'" => "__('Director')",
    "'Permanent'" => "__('Permanent')",
    "'Contract'" => "__('Contract')",
    "'Temporary'" => "__('Temporary')",
    "'Active'" => "__('Active')",
    "'Inactive'" => "__('Inactive')",
    "'On Leave'" => "__('On Leave')",
    "'Terminated'" => "__('Terminated')",
    "'Suspended'" => "__('Suspended')",
    "'Suspend Payment?'" => "__('Suspend Payment?')",
    "'Education'" => "__('Education')",
    "'High School'" => "__('High School')",
    "'Certificate'" => "__('Certificate')",
    "'Diploma'" => "__('Diploma')",
    "'Bachelor\'s Degree'" => "__('Bachelor\'s Degree')",
    "'Master\'s Degree'" => "__('Master\'s Degree')",
    "'PHD'" => "__('PHD')",
    "'Educational Institution'" => "__('Educational Institution')",
    "'Uniform Sizes'" => "__('Uniform Sizes')",
    "'Shirt Size'" => "__('Shirt Size')",
    "'Pant Size'" => "__('Pant Size')",
    "'Shoe Size (Casual)'" => "__('Shoe Size (Casual)')",
    "'Shoe Size (Leather)'" => "__('Shoe Size (Leather)')",
    "'Hat Size'" => "__('Hat Size')",
    "'Cloth Size'" => "__('Cloth Size')",
    "'Rain Cloth Size'" => "__('Rain Cloth Size')",
    "'Jacket Size'" => "__('Jacket Size')",
    "'T-Shirt Size'" => "__('T-Shirt Size')",
    "'Training'" => "__('Training')",
    "'Name Details'" => "__('Name Details')",
    "'Basic & Contact'" => "__('Basic & Contact')",
    "'Education & Training'" => "__('Education & Training')",
    "'Employee Details'" => "__('Employee Details')",
    "'ID'" => "__('ID')",
    "'Name (አማርኛ)'" => "__('Name (Amharic)')",
    "'Name (English)'" => "__('Name (English)')",
    "'Phone'" => "__('Phone')",
    "'Male'" => "__('Male')",
    "'Female'" => "__('Female')",
    "'Employees'" => "__('Employees')",
    "'Employee'" => "__('Employee')",
    "'Human Resources'" => "__('Human Resources')",
];

foreach ($files as $file) {
    if (!file_exists($file)) {
        echo "File not found: $file\n";
        continue;
    }
    $content = file_get_contents($file);
    foreach ($replacements as $search => $replace) {
        $content = str_replace($search, $replace, $content);
    }
    file_put_contents($file, $content);
    echo "Updated $file\n";
}
