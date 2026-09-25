<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Employee;

$o1 = User::where('email', 'field.officer@gmail.com')->first();
$o2 = User::where('email', 'enforcement.officer@gmail.com')->first();

if ($o1 && !Employee::where('user_id', $o1->id)->exists()) {
    Employee::create([
        'user_id' => $o1->id,
        'employee_id' => 'CEA0001',
        'first_name_am' => 'አበበ',
        'last_name_am' => 'በቀለ',
        'first_name_en' => 'Abebe',
        'last_name_en' => 'Bekele',
        'gender' => 'male',
        'age' => 28,
        'email' => $o1->email,
        'phone' => '0911223344',
        'sub_city_id' => 4,
        'woreda_id' => 36,
        'position' => 'የደንብ መተላለፍ ቁጥጥርና ኢንስፔክሽን ባለሙያ',
        'rank' => 'Officer',
        'status' => 'active',
        'hire_date' => now()->subYears(2),
    ]);
    echo "Created Employee for {$o1->name}\n";
}

if ($o2 && !Employee::where('user_id', $o2->id)->exists()) {
    Employee::create([
        'user_id' => $o2->id,
        'employee_id' => 'CEA0002',
        'first_name_am' => 'ጫላ',
        'last_name_am' => 'ደበበ',
        'first_name_en' => 'Chala',
        'last_name_en' => 'Debebe',
        'gender' => 'male',
        'age' => 30,
        'email' => $o2->email,
        'phone' => '0922334455',
        'sub_city_id' => 4,
        'woreda_id' => 36,
        'position' => 'የደንብ መተላለፍ ቁጥጥር እርምጃ አወሳሰድ ሠራተኛ',
        'rank' => 'Officer',
        'status' => 'active',
        'hire_date' => now()->subYears(1),
    ]);
    echo "Created Employee for {$o2->name}\n";
}

echo "EMPLOYEES_READY\n";
