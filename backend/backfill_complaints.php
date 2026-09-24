<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Complaint;
use App\Models\SubCity;

$bole = SubCity::where('name_am', 'ቦሌ')->orWhere('name_en', 'Bole')->first();
echo "Bole SubCity ID: {$bole->id}\n";

$updated = 0;
foreach (Complaint::whereNull('sub_city_id')->get() as $c) {
    // If incident_location is Bole or empty, assign to Bole
    $c->sub_city_id = $bole->id;
    if (empty($c->incident_location)) {
        $c->incident_location = 'Bole Sub-City Center';
    }
    $c->save();
    $updated++;
    echo "Updated complaint ID {$c->id} (Ticket: {$c->ticket_number}) with sub_city_id = {$bole->id}\n";
}

echo "Total updated: {$updated}\n";

// Invalidate cache
\App\Services\Cache\WidgetCacheManager::invalidate('complaints');
echo "Cache invalidated.\n";
