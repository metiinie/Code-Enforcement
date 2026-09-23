<?php
try {
    $pdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=callcenter', 'root', '1832', [
        PDO::ATTR_TIMEOUT => 2,
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    echo "=== Officers Table ===\n";
    $officers = $pdo->query("SELECT id, user_id, badge_number, `rank`, department_id FROM officers")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($officers as $o) {
        echo "Officer ID: {$o['id']} | UserID: {$o['user_id']} | Badge: {$o['badge_number']} | Rank: {$o['rank']}\n";
    }

    echo "\n=== Departments ===\n";
    $depts = $pdo->query("SELECT id, name_en, name_am FROM departments")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($depts as $d) {
        echo "Dept ID: {$d['id']} | Name: {$d['name_en']}\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
