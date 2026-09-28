<?php

namespace Tests\Unit;

use App\Filament\Resources\ComplaintResource;
use App\Models\CaseAssignment;
use App\Models\CaseUpdate;
use App\Models\Complaint;
use App\Models\Department;
use App\Models\Officer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ComplaintWorkflowGapsTest extends TestCase
{
    use DatabaseTransactions;

    private function createMockUserWithRole(int $id, string $name, string $roleName): User
    {
        $user = new User();
        $user->id = $id;
        $user->name = $name;

        $role = new Role([
            'id' => $id,
            'name' => $roleName,
            'guard_name' => 'web',
        ]);
        $role->setRelation('permissions', collect());

        $user->setRelation('roles', collect([$role]));
        $user->setRelation('permissions', collect());

        return $user;
    }

    public function test_can_send_survey_visible_for_city_admin_on_resolved_complaint(): void
    {
        $cityAdmin = $this->createMockUserWithRole(101, 'City Admin', 'admin');
        
        $complaint = new Complaint();
        $complaint->status = 'resolved';
        $complaint->email = null; // Even without pre-existing email!
        $complaint->phone = '+251911223344';

        $this->assertTrue(ComplaintResource::canSendSurvey($complaint, $cityAdmin));
    }

    public function test_can_send_survey_visible_for_city_admin_on_closed_complaint(): void
    {
        $cityAdmin = $this->createMockUserWithRole(102, 'City Admin', 'admin');
        
        $complaint = new Complaint();
        $complaint->status = 'closed';
        $complaint->phone = '+251911223344';

        $this->assertTrue(ComplaintResource::canSendSurvey($complaint, $cityAdmin));
    }

    public function test_can_send_survey_visible_for_super_admin_and_supervisor(): void
    {
        $superAdmin = $this->createMockUserWithRole(103, 'Super Admin', 'super_admin');
        $supervisor = $this->createMockUserWithRole(104, 'Bole Supervisor', 'supervisor');

        $complaint = new Complaint();
        $complaint->status = 'resolved';

        $this->assertTrue(ComplaintResource::canSendSurvey($complaint, $superAdmin));
        $this->assertTrue(ComplaintResource::canSendSurvey($complaint, $supervisor));
    }

    public function test_can_send_survey_hidden_on_pending_or_in_progress_complaints(): void
    {
        $cityAdmin = $this->createMockUserWithRole(105, 'City Admin', 'admin');

        $pendingComplaint = new Complaint();
        $pendingComplaint->status = 'pending';

        $progressComplaint = new Complaint();
        $progressComplaint->status = 'in_progress';

        $this->assertFalse(ComplaintResource::canSendSurvey($pendingComplaint, $cityAdmin));
        $this->assertFalse(ComplaintResource::canSendSurvey($progressComplaint, $cityAdmin));
    }

    public function test_can_assign_complaint_logic(): void
    {
        $admin = $this->createMockUserWithRole(106, 'Admin User', 'admin');
        $fieldOfficer = $this->createMockUserWithRole(107, 'Field Patrol', 'field_officer');
        $supervisor = $this->createMockUserWithRole(108, 'Supervisor', 'supervisor');

        $pending = new Complaint(['status' => 'pending', 'assigned_to' => null]);
        $underReview = new Complaint(['status' => 'under_review', 'assigned_to' => null]);
        $assigned = new Complaint(['status' => 'assigned', 'assigned_to' => 201]);
        $investigating = new Complaint(['status' => 'investigating', 'assigned_to' => 201]);
        $resolved = new Complaint(['status' => 'resolved', 'assigned_to' => 201]);
        $closed = new Complaint(['status' => 'closed', 'assigned_to' => 201]);

        // 1. Role-level assignment capability
        $this->assertTrue(ComplaintResource::canUserAssignComplaints($admin));
        $this->assertTrue(ComplaintResource::canUserAssignComplaints($supervisor));
        $this->assertFalse(ComplaintResource::canUserAssignComplaints($fieldOfficer));

        // 2. Initial Assign Action (visible ONLY when unassigned)
        $this->assertTrue(ComplaintResource::canAssignComplaint($pending, $admin));
        $this->assertTrue(ComplaintResource::canAssignComplaint($underReview, $admin));
        // Once assigned, initial "Assign" is hidden to prevent duplicate assignment loops
        $this->assertFalse(ComplaintResource::canAssignComplaint($assigned, $admin));
        $this->assertFalse(ComplaintResource::canAssignComplaint($investigating, $admin));
        // Field officers can never assign
        $this->assertFalse(ComplaintResource::canAssignComplaint($pending, $fieldOfficer));
        $this->assertFalse(ComplaintResource::canAssignComplaint($assigned, $fieldOfficer));

        // 3. Reassign Action (visible ONLY for active assigned cases)
        $this->assertFalse(ComplaintResource::canReassignComplaint($pending, $admin));
        $this->assertTrue(ComplaintResource::canReassignComplaint($assigned, $admin));
        $this->assertTrue(ComplaintResource::canReassignComplaint($investigating, $admin));
        // Field officers cannot reassign
        $this->assertFalse(ComplaintResource::canReassignComplaint($assigned, $fieldOfficer));

        // 4. Closed or resolved cases can neither be assigned nor reassigned
        $this->assertFalse(ComplaintResource::canAssignComplaint($resolved, $admin));
        $this->assertFalse(ComplaintResource::canAssignComplaint($closed, $admin));
        $this->assertFalse(ComplaintResource::canReassignComplaint($resolved, $admin));
        $this->assertFalse(ComplaintResource::canReassignComplaint($closed, $admin));
    }

    public function test_dispatch_survey_records_audit_and_updates_contact(): void
    {
        $complaint = Complaint::create([
            'full_name' => 'Alemayehu Tadesse',
            'phone' => '+251911998877',
            'email' => 'alemayehu.orig@example.com',
            'complaint_type' => 'service_delivery',
            'description' => 'Delayed business inspection',
            'priority' => 'medium',
            'status' => 'resolved',
        ]);

        $data = [
            'channel' => 'both',
            'recipient_email' => 'alemayehu@example.com',
            'recipient_phone' => '+251911998877',
            'survey_url' => 'https://icams.addisababa.gov.et/survey/CMP-TEST-123',
            'survey_message' => 'Thank you for your feedback.',
        ];

        ComplaintResource::dispatchSurvey($complaint, $data);

        $audit = CaseUpdate::where('caseable_id', $complaint->id)
            ->where('caseable_type', Complaint::class)
            ->where('update_type', 'public_update')
            ->first();

        $this->assertNotNull($audit);
        $this->assertStringContainsString('Satisfaction survey dispatched via BOTH', $audit->message);
    }

    public function test_update_complaint_status_persists_resolution_and_audit(): void
    {
        $complaint = Complaint::create([
            'full_name' => 'Tigist Haile',
            'phone' => '+251922334455',
            'email' => 'tigist@example.com',
            'complaint_type' => 'harassment',
            'description' => 'Dispute over street signage',
            'priority' => 'high',
            'status' => 'assigned',
        ]);

        ComplaintResource::updateComplaintStatus($complaint, [
            'status' => 'resolved',
            'resolution_summary' => 'Signage verified conforming to municipal code. Dispute settled peacefully.',
        ]);

        $complaint->refresh();
        $this->assertEquals('resolved', $complaint->status);
        $this->assertEquals('Signage verified conforming to municipal code. Dispute settled peacefully.', $complaint->resolution);
        $this->assertNotNull($complaint->resolved_at);

        $update = CaseUpdate::where('caseable_id', $complaint->id)
            ->where('update_type', 'status_change')
            ->first();

        $this->assertNotNull($update);
        $this->assertStringContainsString('Resolved', $update->message);
    }

    public function test_segregation_of_duties_internal_affairs_complaint(): void
    {
        $fieldOfficer = $this->createMockUserWithRole(201, 'Patrol Abebe', 'field_officer');
        $supervisor = $this->createMockUserWithRole(202, 'Supervisor Kebede', 'supervisor');

        // Internal affairs complaint: corruption allegations
        $complaint = new Complaint();
        $complaint->complaint_type = 'corruption';
        $complaint->description = 'Demanded bribe during construction audit';

        $this->assertTrue($complaint->isInternalAffairs());
        // Field officer CANNOT investigate
        $this->assertFalse($complaint->canBeInvestigatedBy($fieldOfficer));
        // Supervisor CAN investigate
        $this->assertTrue($complaint->canBeInvestigatedBy($supervisor));
    }

    public function test_assign_complaint_updates_status_and_creates_assignment_and_update(): void
    {
        $officerUser = User::first() ?? User::factory()->create();

        $complaint = Complaint::create([
            'full_name' => 'Dawit Bekele',
            'phone' => '+251933445566',
            'email' => 'dawit@example.com',
            'complaint_type' => 'service_delivery',
            'description' => 'Business permit inspection request',
            'priority' => 'medium',
            'status' => 'pending',
        ]);

        ComplaintResource::assignComplaint($complaint, [
            'assigned_to' => $officerUser->id,
            'assignment_note' => 'Inspect kiosk premises on Monday morning',
            'due_date' => now()->addDays(4)->toDateString(),
            'priority' => 'high',
        ]);

        $complaint->refresh();
        $this->assertEquals('assigned', $complaint->status);
        $this->assertEquals($officerUser->id, $complaint->assigned_to);
        $this->assertEquals('high', $complaint->priority);
        $this->assertStringContainsString('Inspect kiosk premises on Monday morning', $complaint->investigation_notes);

        $assignment = CaseAssignment::where('complaint_id', $complaint->id)->first();
        $this->assertNotNull($assignment);
        $this->assertEquals('assigned', $assignment->status);
        $this->assertEquals('Inspect kiosk premises on Monday morning', $assignment->notes);

        $caseUpdate = CaseUpdate::where('caseable_id', $complaint->id)
            ->where('update_type', 'assignment')
            ->first();
        $this->assertNotNull($caseUpdate);
        $this->assertStringContainsString($officerUser->name, $caseUpdate->message);
    }

    public function test_bulk_assign_multiple_pending_complaints_to_one_officer(): void
    {
        $officerUser = User::first() ?? User::factory()->create();

        $c1 = Complaint::create([
            'full_name' => 'Citizen One',
            'phone' => '+251911111111',
            'email' => 'one@example.com',
            'complaint_type' => 'service_delivery',
            'description' => 'Complaint 1 pending',
            'priority' => 'low',
            'status' => 'pending',
        ]);

        $c2 = Complaint::create([
            'full_name' => 'Citizen Two',
            'phone' => '+251922222222',
            'email' => 'two@example.com',
            'complaint_type' => 'goods_confiscation',
            'description' => 'Complaint 2 pending',
            'priority' => 'medium',
            'status' => 'pending',
        ]);

        $c3 = Complaint::create([
            'full_name' => 'Citizen Three (Resolved)',
            'phone' => '+251933333333',
            'email' => 'three@example.com',
            'complaint_type' => 'other',
            'description' => 'Complaint 3 already resolved',
            'priority' => 'high',
            'status' => 'resolved',
        ]);

        $records = collect([$c1, $c2, $c3]);

        $result = ComplaintResource::bulkAssignComplaints($records, [
            'assigned_to' => $officerUser->id,
            'assignment_note' => 'Batch investigation order #44',
            'due_date' => now()->addDays(5)->toDateString(),
            'priority' => 'urgent',
            'reassign_existing' => true,
        ]);

        $this->assertEquals(2, $result['count']);
        $this->assertCount(1, $result['skipped']);
        $this->assertStringContainsString('already resolved', $result['skipped'][0]);

        $c1->refresh();
        $c2->refresh();
        $c3->refresh();

        $this->assertEquals('assigned', $c1->status);
        $this->assertEquals($officerUser->id, $c1->assigned_to);
        $this->assertEquals('urgent', $c1->priority);
        $this->assertStringContainsString('Batch investigation order #44', $c1->investigation_notes);

        $this->assertEquals('assigned', $c2->status);
        $this->assertEquals($officerUser->id, $c2->assigned_to);
        $this->assertEquals('urgent', $c2->priority);

        // c3 was resolved, so it remained resolved and untouched!
        $this->assertEquals('resolved', $c3->status);
    }

    public function test_reassign_complaint_transfers_assignment_and_audits(): void
    {
        $officerA = User::first() ?? User::factory()->create();
        $officerB = User::where('id', '!=', $officerA->id)->first() ?? User::factory()->create(['name' => 'Officer Bekele', 'email' => 'bekele.reassign@example.com']);

        $complaint = Complaint::create([
            'full_name' => 'Reassignment Test Citizen',
            'phone' => '+251912345678',
            'email' => 'reassign@example.com',
            'complaint_type' => 'sanitation',
            'description' => 'Test case for officer transfer',
            'priority' => 'medium',
            'status' => 'pending',
        ]);

        // First assignment
        ComplaintResource::assignComplaint($complaint, [
            'assigned_to' => $officerA->id,
            'assignment_note' => 'Initial assignment to Officer A',
            'due_date' => now()->addDays(5)->toDateString(),
            'priority' => 'medium',
        ]);

        $complaint->refresh();
        $this->assertEquals('assigned', $complaint->status);
        $this->assertEquals($officerA->id, $complaint->assigned_to);

        // Reassignment to Officer B
        ComplaintResource::assignComplaint($complaint, [
            'assigned_to' => $officerB->id,
            'assignment_note' => 'Transferred because Officer A is on leave',
            'due_date' => now()->addDays(7)->toDateString(),
            'priority' => 'high',
        ]);

        $complaint->refresh();
        $this->assertEquals('assigned', $complaint->status);
        $this->assertEquals($officerB->id, $complaint->assigned_to);
        $this->assertEquals('high', $complaint->priority);

        // Verify previous assignment is marked as transferred
        $prevAssignment = CaseAssignment::where('complaint_id', $complaint->id)
            ->where('officer_id', Officer::where('user_id', $officerA->id)->value('id'))
            ->first();
        $this->assertNotNull($prevAssignment);
        $this->assertEquals('transferred', $prevAssignment->status);

        // Verify new assignment is assigned
        $newAssignment = CaseAssignment::where('complaint_id', $complaint->id)
            ->where('officer_id', Officer::where('user_id', $officerB->id)->value('id'))
            ->first();
        $this->assertNotNull($newAssignment);
        $this->assertEquals('assigned', $newAssignment->status);

        // Verify reassignment audit trail
        $reassignAudit = CaseUpdate::where('caseable_id', $complaint->id)
            ->where('update_type', 'assignment')
            ->where('message', 'like', '%Reassigned from%')
            ->first();
        $this->assertNotNull($reassignAudit);
        $this->assertStringContainsString('Reassigned from', $reassignAudit->message);
        $this->assertStringContainsString($officerB->name, $reassignAudit->message);
    }
}

