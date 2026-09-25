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

        $pending = new Complaint(['status' => 'pending']);
        $assigned = new Complaint(['status' => 'assigned']);
        $resolved = new Complaint(['status' => 'resolved']);
        $closed = new Complaint(['status' => 'closed']);

        // Admin can assign pending and assigned (for reassignment)
        $this->assertTrue(ComplaintResource::canAssignComplaint($pending, $admin));
        $this->assertTrue(ComplaintResource::canAssignComplaint($assigned, $admin));

        // Cannot assign closed or resolved cases
        $this->assertFalse(ComplaintResource::canAssignComplaint($resolved, $admin));
        $this->assertFalse(ComplaintResource::canAssignComplaint($closed, $admin));

        // Regular field officer cannot assign complaints
        $this->assertFalse(ComplaintResource::canAssignComplaint($pending, $fieldOfficer));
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
}
