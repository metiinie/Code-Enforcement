<?php

$en = json_decode(file_get_contents(__DIR__ . '/lang/en.json'), true);
$am = json_decode(file_get_contents(__DIR__ . '/lang/am.json'), true);
$om = json_decode(file_get_contents(__DIR__ . '/lang/om.json'), true);

echo "Total EN keys: " . count($en) . "\n";
echo "Total AM keys: " . count($am) . "\n";
echo "Total OM keys: " . count($om) . "\n";
