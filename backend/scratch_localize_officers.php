<?php
$file = 'app/Filament/Resources/OfficerResource.php';

$replacements = [
    "'Officer Details'" => "__('Officer Details')",
    "'Badge Number'" => "__('Badge Number')",
    "'Linked User Account'" => "__('Linked User Account')",
    "'Department'" => "__('Department')",
    "'Rank (English)'" => "__('Rank (English)')",
    "'Rank (አማርኛ)'" => "__('Rank (Amharic)')",
    "'Specialization'" => "__('Specialization')",
    "'General Law Enforcement'" => "__('General Law Enforcement')",
    "'Financial Crimes'" => "__('Financial Crimes')",
    "'Narcotics'" => "__('Narcotics')",
    "'Traffic Enforcement'" => "__('Traffic Enforcement')",
    "'Cybercrime'" => "__('Cybercrime')",
    "'Criminal Investigations'" => "__('Criminal Investigations')",
    "'Administration'" => "__('Administration')",
    "'Contact Phone'" => "__('Contact Phone')",
    "'Date Joined'" => "__('Date Joined')",
    "'Status'" => "__('Status')",
    "'Active'" => "__('Active')",
    "'On Leave'" => "__('On Leave')",
    "'Suspended'" => "__('Suspended')",
    "'Retired'" => "__('Retired')",
    "'Transferred'" => "__('Transferred')",
    "'Notes'" => "__('Notes')",
    "'Badge #'" => "__('Badge #')",
    "'Officer Name'" => "__('Officer Name')",
    "'Rank'" => "__('Rank')",
    "'Joined'" => "__('Joined')"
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
