<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$emails = [
    'superadmin@gmail.com',
    'admin@gmail.com',
    'callcenter.agent@gmail.com',
    'callcenter.manager@gmail.com',
    'coordinator@gmail.com',
    'supervisor@gmail.com',
    'field.officer@gmail.com',
    'enforcement.officer@gmail.com',
];

echo "=== ROLES & PASSWORDS VERIFICATION ===" . PHP_EOL;
foreach ($emails as $email) {
    $user = App\Models\User::where('email', $email)->first();
    if (! $user) {
        echo "❌ {$email} -> NOT FOUND" . PHP_EOL;
        continue;
    }

    $roles = $user->getRoleNames()->implode(', ');
    $passCheck = Illuminate\Support\Facades\Hash::check('123456', $user->password);
    $status = $passCheck ? "✅ PASSWORD VERIFIED (123456)" : "❌ FAILED";

    echo "{$email} | Role: [{$roles}] | {$status}" . PHP_EOL;
}
