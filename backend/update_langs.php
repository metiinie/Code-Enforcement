<?php
$amPath = __DIR__ . '/lang/am.json';
$enPath = __DIR__ . '/lang/en.json';

$am = json_decode(file_exists($amPath) ? file_get_contents($amPath) : '{}', true) ?: [];
$en = json_decode(file_exists($enPath) ? file_get_contents($enPath) : '{}', true) ?: [];

$newTranslations = [
    // Groups
    'Case Management' => ['am' => 'የጉዳይ አስተዳደር', 'en' => 'Case Management'],
    'Penalty & Action' => ['am' => 'ቅጣት እና እርምጃ', 'en' => 'Penalty & Action'],
    'Awareness Management' => ['am' => 'የግንዛቤ ማስጨበጫ', 'en' => 'Awareness Management'],
    'Shift Management' => ['am' => 'የፈረቃ አስተዳደር', 'en' => 'Shift Management'],
    'Human Resources' => ['am' => 'የሰው ኃይል አስተዳደር', 'en' => 'Human Resources'],
    'Reports' => ['am' => 'ሪፖርቶች', 'en' => 'Reports'],
    'User Management' => ['am' => 'የተጠቃሚ አስተዳደር', 'en' => 'User Management'],
    'Administration' => ['am' => 'የስርዓት አስተዳደር', 'en' => 'Administration'],

    // Navigation Labels & Entities
    'Dashboard' => ['am' => 'ዳሽቦርድ', 'en' => 'Dashboard'],
    'Complaints' => ['am' => 'አቤቱታዎች', 'en' => 'Complaints'],
    'Complaint' => ['am' => 'አቤቱታ', 'en' => 'Complaint'],
    'Tips' => ['am' => 'ጥቆማዎች', 'en' => 'Tips'],
    'Tip' => ['am' => 'ጥቆማ', 'en' => 'Tip'],
    'Case Assignments' => ['am' => 'የጉዳይ ስምሪቶች', 'en' => 'Case Assignments'],
    'Case Assignment' => ['am' => 'የጉዳይ ስምሪት', 'en' => 'Case Assignment'],
    'Escalations' => ['am' => 'የተላለፉ ጉዳዮች', 'en' => 'Escalations'],
    'Escalation' => ['am' => 'የተላለፈ ጉዳይ', 'en' => 'Escalation'],

    'Penalty Schedules' => ['am' => 'የቅጣት ሰንጠረዥ', 'en' => 'Penalty Schedules'],
    'Penalty Schedule' => ['am' => 'የቅጣት ሰንጠረዥ', 'en' => 'Penalty Schedule'],
    'Violators' => ['am' => 'ደንብ ተላላፊዎች', 'en' => 'Violators'],
    'Violator' => ['am' => 'ደንብ ተላላፊ', 'en' => 'Violator'],
    'Penalty Types' => ['am' => 'የቅጣት አይነቶች', 'en' => 'Penalty Types'],
    'Penalty Type' => ['am' => 'የቅጣት አይነት', 'en' => 'Penalty Type'],
    'Violation Records' => ['am' => 'የደንብ መተላለፍ መዝገቦች', 'en' => 'Violation Records'],
    'Violation Record' => ['am' => 'የደንብ መተላለፍ መዝገብ', 'en' => 'Violation Record'],
    'Action Types' => ['am' => 'የእርምጃ አይነቶች', 'en' => 'Action Types'],
    'Action Type' => ['am' => 'የእርምጃ አይነት', 'en' => 'Action Type'],
    'Incident Reports' => ['am' => 'የክስተት ሪፖርቶች', 'en' => 'Incident Reports'],
    'Incident Report' => ['am' => 'የክስተት ሪፖርት', 'en' => 'Incident Report'],
    'SMS Messages' => ['am' => 'የSMS መልዕክቶች', 'en' => 'SMS Messages'],
    'SMS Message' => ['am' => 'የSMS መልዕክት', 'en' => 'SMS Message'],

    'Campaigns' => ['am' => 'ዘመቻዎች', 'en' => 'Campaigns'],
    'Campaign' => ['am' => 'ዘመቻ', 'en' => 'Campaign'],
    'Engagement Logs' => ['am' => 'የተሳትፎ ምዝገባ', 'en' => 'Engagement Logs'],
    'Engagement Log' => ['am' => 'የተሳትፎ ምዝገባ', 'en' => 'Engagement Log'],
    'Information Log' => ['am' => 'የግንዛቤ መረጃ ትንታኔ', 'en' => 'Information Log'],

    'Shift Types' => ['am' => 'የፈረቃ ዓይነቶች', 'en' => 'Shift Types'],
    'Shift Type' => ['am' => 'የፈረቃ ዓይነት', 'en' => 'Shift Type'],
    'Shift Assignments' => ['am' => 'የፈረቃ ምደባዎች', 'en' => 'Shift Assignments'],
    'Shift Assignment' => ['am' => 'የፈረቃ ምደባ', 'en' => 'Shift Assignment'],
    'Attendance' => ['am' => 'የሥራ ገበታ (አቴንዳንስ)', 'en' => 'Attendance'],
    'Daily Reports' => ['am' => 'ዕለታዊ ሪፖርቶች', 'en' => 'Daily Reports'],
    'Daily Report' => ['am' => 'ዕለታዊ ሪፖርት', 'en' => 'Daily Report'],
    'Leave Management' => ['am' => 'የፈቃድ አስተዳደር', 'en' => 'Leave Management'],
    'Leave Requests' => ['am' => 'የፈቃድ ጥያቄዎች', 'en' => 'Leave Requests'],
    'Leave Request' => ['am' => 'የፈቃድ ጥያቄ', 'en' => 'Leave Request'],
    'Shift Swap' => ['am' => 'የፈረቃ ልውውጥ', 'en' => 'Shift Swap'],
    'Shift Swaps' => ['am' => 'የፈረቃ ልውውጦች', 'en' => 'Shift Swaps'],

    'Officers' => ['am' => 'ደንብ አስከባሪዎች', 'en' => 'Officers'],
    'Officer' => ['am' => 'ደንብ አስከባሪ', 'en' => 'Officer'],
    'Employees' => ['am' => 'ሠራተኞች', 'en' => 'Employees'],
    'Employee' => ['am' => 'ሠራተኛ', 'en' => 'Employee'],
    'Departments' => ['am' => 'መምሪያዎች', 'en' => 'Departments'],
    'Department' => ['am' => 'መምሪያ', 'en' => 'Department'],
    'Uniform Inventory' => ['am' => 'የደንብ ልብስ ክምችት', 'en' => 'Uniform Inventory'],
    'Uniform Distribution' => ['am' => 'የደንብ ልብስ ስርጭት', 'en' => 'Uniform Distribution'],
    'Employee Reports' => ['am' => 'የሠራተኞች ሪፖርት', 'en' => 'Employee Reports'],
    'My Profile' => ['am' => 'የግል መረጃዬ', 'en' => 'My Profile'],

    'Quarterly Reports' => ['am' => 'የሩብ ዓመት ሪፖርት', 'en' => 'Quarterly Reports'],
    'Quarterly Report' => ['am' => 'የሩብ ዓመት ሪፖርት', 'en' => 'Quarterly Report'],

    'Users' => ['am' => 'ተጠቃሚዎች', 'en' => 'Users'],
    'User' => ['am' => 'ተጠቃሚ', 'en' => 'User'],
    'Roles' => ['am' => 'ሚናዎች', 'en' => 'Roles'],
    'Role' => ['am' => 'ሚና', 'en' => 'Role'],
    'Permissions' => ['am' => 'ፈቃዶች', 'en' => 'Permissions'],
    'Permission' => ['am' => 'ፈቃድ', 'en' => 'Permission'],

    'Announcements' => ['am' => 'ማስታወቂያዎች', 'en' => 'Announcements'],
    'Announcement' => ['am' => 'ማስታወቂያ', 'en' => 'Announcement'],
    'Site Settings' => ['am' => 'የስርዓት ቅንብሮች', 'en' => 'Site Settings'],
];

foreach ($newTranslations as $key => $vals) {
    $am[$key] = $vals['am'];
    $en[$key] = $vals['en'];
}

file_put_contents($amPath, json_encode($am, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
file_put_contents($enPath, json_encode($en, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

echo "Successfully updated am.json (" . count($am) . " keys) and en.json (" . count($en) . " keys)\n";
