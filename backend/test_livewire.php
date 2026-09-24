<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Filament\Resources\ComplaintResource\Pages\ListComplaints;
use Livewire\Livewire;

$admin = User::where('email', 'admin@gmail.com')->first();
auth()->login($admin);

try {
    $component = Livewire::test(ListComplaints::class);
    echo "Livewire test rendered successfully!\n";
    $records = $component->instance()->getTableRecords();
    echo "Table records count: " . $records->count() . "\n";
    foreach ($records as $r) {
        echo "  - Record: ID {$r->id}, Ticket: {$r->ticket_number}, Name: {$r->full_name}, Status: {$r->status}\n";
    }
} catch (\Throwable $e) {
    echo "Livewire test failed: " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n";
}
