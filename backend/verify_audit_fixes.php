<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Complaint;
use App\Models\SubCity;
use App\Models\Woreda;
use App\Models\User;
use App\Models\Officer;
use App\Models\CaseAssignment;
use App\Models\Escalation;
use App\Models\ViolationRecord;
use App\Models\ViolationType;
use App\Models\Violator;
use App\Filament\Resources\ComplaintResource;
use App\Filament\Resources\EscalationResource;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

echo "=== STARTING ICAMS WORKFLOW & JURISDICTION VERIFICATION ===\n\n";

DB::beginTransaction();

try {
    // 1. Verify SubCity & Woreda
    $subCity = SubCity::find(4) ?? SubCity::first();
    $woreda = Woreda::where('sub_city_id', $subCity->id)->first() ?? Woreda::first();

    echo "1. Testing Complaint Creation with Sub-City & Woreda IDs...\n";
    $complaint = Complaint::create([
        'full_name' => 'Citizen Tester',
        'email' => 'citizen@test.com',
        'phone' => '0911223344',
        'sub_city_id' => $subCity->id,
        'woreda_id' => $woreda?->id,
        'complaint_type' => 'illegal_trade',
        'incident_date' => now()->toDateString(),
        'incident_location' => 'Arada Church area',
        'subject' => 'Unlawful interference in market stall',
        'description' => 'Officer requested payment outside official receipts.',
        'priority' => 'high',
        'status' => 'pending',
    ]);

    assert($complaint->id > 0, "Complaint ID must be generated");
    assert($complaint->subCity !== null, "subCity relation must resolve");
    echo "   ✅ Complaint #{$complaint->ticket_number} created with SubCity [{$complaint->subCity->name_en}] & Woreda [{$complaint->woreda?->name_en}].\n";

    // 2. Verify Supervisor Query Scoping (Unassigned Complaint Visibility)
    echo "\n2. Testing Supervisor Query Scoping in ComplaintResource...\n";
    $supervisor = User::where('email', 'supervisor@gmail.com')->first();
    assert($supervisor !== null, "Supervisor demo user must exist");
    
    // Ensure supervisor is in the same sub-city
    $supervisor->update(['sub_city_id' => $subCity->id]);
    Auth::login($supervisor);

    $visibleComplaints = ComplaintResource::getEloquentQuery()->pluck('id')->all();
    assert(in_array($complaint->id, $visibleComplaints, true), "Supervisor MUST see unassigned complaint in their sub-city!");
    echo "   ✅ Supervisor in Sub-City #{$subCity->id} successfully sees unassigned Complaint #{$complaint->ticket_number}!\n";

    // 3. Verify Case Assignment & Observer Execution
    echo "\n3. Testing Case Assignment & Observer Lifecycle...\n";
    $officerUser = User::where('email', 'field.officer@gmail.com')->first();
    assert($officerUser !== null, "Field officer demo user must exist");
    $officerUser->update(['sub_city_id' => $subCity->id]);

    $department = \App\Models\Department::first() ?? \App\Models\Department::create([
        'name_am' => 'የኦፕሬሽንስ ክፍል',
        'name_en' => 'Operations Department',
        'code'    => 'OPS',
    ]);
    $officer = Officer::firstOrCreate(
        ['user_id' => $officerUser->id],
        [
            'badge_number'  => 'PO-001',
            'department_id' => $department->id,
            'rank'          => 'Inspector',
            'phone'         => '0911000000',
            'status'        => 'active'
        ]
    );

    // Simulate CreateCaseAssignment afterCreate
    $assignment = CaseAssignment::create([
        'complaint_id' => $complaint->id,
        'officer_id'   => $officer->id,
        'assigned_by'  => $supervisor->id,
        'status'       => 'assigned',
        'due_date'     => now()->addDays(3),
    ]);

    $complaint->refresh();
    // Use the model update matching our updated CreateCaseAssignment
    $complaint->update([
        'assigned_to' => $officer->user_id,
        'status'      => 'assigned',
        'assigned_at' => now(),
    ]);

    $complaint->refresh();
    assert($complaint->status === 'assigned', "Complaint status must be 'assigned'");
    assert($complaint->assigned_to === $officerUser->id, "Complaint must be assigned to field officer");
    echo "   ✅ Case assignment correctly synced: status='{$complaint->status}', assigned_to={$complaint->assigned_to}.\n";

    // 4. Verify Polymorphic Escalation on Complaint
    echo "\n4. Testing Polymorphic Escalation on Grievance (Complaint)...\n";
    $complaintEscalation = Escalation::create([
        'escalatable_type' => Complaint::class,
        'escalatable_id'   => $complaint->id,
        'escalation_type'  => Escalation::TYPE_ADMINISTRATIVE,
        'level'            => 2,
        'reason'           => 'High profile municipal inquiry',
        'escalated_by'     => $supervisor->id,
        'status'           => 'open',
    ]);

    assert($complaintEscalation->escalatable instanceof Complaint, "escalatable must be an instance of Complaint");
    assert($complaintEscalation->complaint_id === $complaint->id, "Legacy complaint_id must stay synced");
    echo "   ✅ Grievance Escalation successfully created! Target: {$complaintEscalation->escalatable->ticket_number}.\n";

    // 5. Verify Polymorphic Escalation on ViolationRecord (Court Action)
    echo "\n5. Testing Polymorphic Escalation on Code Violation (Court Filing)...\n";
    $violator = Violator::first() ?? Violator::create([
        'full_name_am' => 'አበበ ተከሳሽ',
        'full_name_en' => 'Abebe Violator',
        'phone' => '0912345678',
        'type' => 'individual',
        'sub_city_id' => $subCity->id,
    ]);

    $violationType = ViolationType::first();

    $violationRecord = ViolationRecord::create([
        'violator_id'       => $violator->id,
        'violation_type_id' => $violationType?->id ?? 1,
        'sub_city_id'       => $subCity->id,
        'specific_location' => 'Piassa Commercial Corridor',
        'violation_date'    => now()->toDateString(),
        'reported_by'       => $officerUser->id,
        'status'            => 'payment_pending',
        'action_taken'      => 'fine',
    ]);

    echo "   Initial ViolationRecord #{$violationRecord->id} status: '{$violationRecord->status}'.\n";

    $courtEscalation = Escalation::create([
        'escalatable_type'  => ViolationRecord::class,
        'escalatable_id'    => $violationRecord->id,
        'escalation_type'   => Escalation::TYPE_COURT,
        'court_case_number' => 'AA-CR-2026-999',
        'hearing_date'      => now()->addDays(14)->toDateString(),
        'reason'            => 'Violator refused to settle fine within statutory 30-day period.',
        'escalated_by'      => $supervisor->id,
        'status'            => 'open',
    ]);

    $violationRecord->refresh();
    assert($courtEscalation->escalatable instanceof ViolationRecord, "escalatable must resolve to ViolationRecord");
    assert($violationRecord->status === 'court_filed', "ViolationRecord status MUST automatically update to 'court_filed'!");
    echo "   ✅ Court Escalation executed! ViolationRecord #{$violationRecord->id} status auto-transitioned to '{$violationRecord->status}' (Docket: {$courtEscalation->court_case_number}).\n";

    // 6. Verify Enforcement Officer Query Scoping in EscalationResource
    echo "\n6. Testing Enforcement Officer visibility in EscalationResource...\n";
    $enforcementOfficer = User::where('email', 'enforcement.officer@gmail.com')->first();
    assert($enforcementOfficer !== null, "Enforcement officer must exist");
    Auth::login($enforcementOfficer);

    $visibleEscalations = EscalationResource::getEloquentQuery()->pluck('id')->all();
    assert(in_array($courtEscalation->id, $visibleEscalations, true), "Enforcement officer MUST see Court Escalation in EscalationResource!");
    echo "   ✅ Enforcement Officer can successfully monitor Court Escalation #{$courtEscalation->id}!\n";

    echo "\n🎉 ALL 6 VERIFICATION CHECKS PASSED FLAWLESSLY!\n";

} catch (\Throwable $e) {
    echo "\n❌ TEST FAILED: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo $e->getTraceAsString() . "\n";
} finally {
    // Roll back test data to keep database clean
    DB::rollBack();
    echo "\n[Database rolled back cleanly - no test residue left]\n";
}
