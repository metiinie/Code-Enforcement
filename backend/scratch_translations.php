<?php

$en = json_decode(file_get_contents('lang/en.json'), true);
$en['Are you sure you want to sign out?'] = 'Are you sure you want to sign out?';
$en['Sign Out'] = 'Sign Out';
$en['Cancel'] = 'Cancel';
ksort($en);
file_put_contents('lang/en.json', json_encode($en, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

$am = json_decode(file_get_contents('lang/am.json'), true);
$am['Are you sure you want to sign out?'] = 'እርግጠኛ ነዎት መውጣት ይፈልጋሉ?';
$am['Sign Out'] = 'ውጣ';
$am['Cancel'] = 'ሰርዝ';
ksort($am);
file_put_contents('lang/am.json', json_encode($am, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

$om = json_decode(file_get_contents('lang/om.json'), true);
$om['Are you sure you want to sign out?'] = 'Dhuguma bahuu barbaaddaa?';
$om['Sign Out'] = 'Bahi';
$om['Cancel'] = 'Haqi';
ksort($om);
file_put_contents('lang/om.json', json_encode($om, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

echo "Added translations.";
