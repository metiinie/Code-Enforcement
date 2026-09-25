<?php

namespace Tests\Unit;

use App\Filament\Resources\TipResource;
use App\Models\Tip;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TipWorkflowGapsTest extends TestCase
{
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

    public function test_render_evidence_html_displays_photos_videos_and_docs(): void
    {
        $tip = new Tip();
        $tip->evidence_files = [
            'tips/2026/09/25/photo1.jpg',
            'tips/2026/09/25/photo2.png',
            'tips/2026/09/25/video1.mp4',
            'tips/2026/09/25/doc1.pdf',
        ];

        $html = TipResource::renderEvidenceHtml($tip);

        $this->assertStringContainsString('Photo Evidence (2)', $html);
        $this->assertStringContainsString('photo1.jpg', $html);
        $this->assertStringContainsString('photo2.png', $html);
        $this->assertStringContainsString('Video Evidence (1)', $html);
        $this->assertStringContainsString('video1.mp4', $html);
        $this->assertStringContainsString('Document Attachments (1)', $html);
        $this->assertStringContainsString('doc1.pdf', $html);
    }

    public function test_render_evidence_html_fallback_when_empty(): void
    {
        $tip = new Tip();
        $tip->evidence_files = [];

        $html = TipResource::renderEvidenceHtml($tip);

        $this->assertStringContainsString('No evidence files attached', $html);
    }

    public function test_can_run_assign_action_allows_supervisor_on_verified_public_tip(): void
    {
        $tip = new Tip();
        $tip->tip_source = Tip::SOURCE_PUBLIC;
        $tip->status = Tip::STATUS_VERIFIED;

        $user = $this->createMockUserWithRole(999, 'Test Supervisor', 'supervisor');
        $this->actingAs($user);

        // Crucial test: Status is VERIFIED, should be assignable by supervisor!
        $this->assertTrue(
            TipResource::canRunAssignAction($tip),
            'Supervisor MUST be able to assign a verified public tip to field patrol'
        );
    }

    public function test_can_run_assign_action_allows_supervisor_on_pending_and_investigating_public_tips(): void
    {
        $user = $this->createMockUserWithRole(999, 'Test Supervisor', 'supervisor');
        $this->actingAs($user);

        $pendingTip = new Tip();
        $pendingTip->tip_source = Tip::SOURCE_PUBLIC;
        $pendingTip->status = Tip::STATUS_PENDING;
        $this->assertTrue(TipResource::canRunAssignAction($pendingTip));

        $investigatingTip = new Tip();
        $investigatingTip->tip_source = Tip::SOURCE_PUBLIC;
        $investigatingTip->status = Tip::STATUS_INVESTIGATING;
        $this->assertTrue(TipResource::canRunAssignAction($investigatingTip));

        $closedTip = new Tip();
        $closedTip->tip_source = Tip::SOURCE_PUBLIC;
        $closedTip->status = Tip::STATUS_CLOSED;
        $this->assertFalse(TipResource::canRunAssignAction($closedTip));
    }

    public function test_can_run_assign_action_denies_unauthenticated_or_unauthorized_users(): void
    {
        auth()->logout();

        $tip = new Tip();
        $tip->tip_source = Tip::SOURCE_PUBLIC;
        $tip->status = Tip::STATUS_VERIFIED;

        $this->assertFalse(TipResource::canRunAssignAction($tip));

        $regularUser = new User();
        $regularUser->id = 888;
        $regularUser->name = 'Regular Citizen';
        $regularUser->setRelation('roles', collect());
        $regularUser->setRelation('permissions', collect());
        $this->actingAs($regularUser);

        $this->assertFalse(TipResource::canRunAssignAction($tip));
    }

    public function test_field_officer_cannot_close_or_escalate_call_tip_directly(): void
    {
        $fieldOfficer = $this->createMockUserWithRole(701, 'Field Patrol Officer', 'field_officer');
        $this->actingAs($fieldOfficer);

        $callTip = new Tip();
        $callTip->tip_source = Tip::SOURCE_CALL_CENTER;
        $callTip->status = Tip::STATUS_UNDER_INVESTIGATION;
        $callTip->sub_city = 'Bole';
        $callTip->woreda = '01';

        $options = TipResource::getInvestigationStatusOptions($callTip, $fieldOfficer);

        // Anti-corruption: Field officer CANNOT close or escalate directly to Sub-City!
        $this->assertArrayNotHasKey(Tip::STATUS_CLOSED, $options, 'Field officer must NOT have power to close cases (Anti-corruption rule)');
        $this->assertArrayNotHasKey(Tip::STATUS_ESCALATED_TO_SUB_CITY, $options, 'Field officer must NOT bypass chain of command to escalate to Sub-City');
        $this->assertArrayHasKey(Tip::STATUS_UNDER_INVESTIGATION, $options, 'Field officer can only submit report under investigation');
    }

    public function test_woreda_coordinator_can_close_and_escalate_woreda_call_tip(): void
    {
        $coordinator = $this->createMockUserWithRole(601, 'Woreda Coordinator', 'woreda_coordinator');
        $this->actingAs($coordinator);

        $callTip = new Tip();
        $callTip->tip_source = Tip::SOURCE_CALL_CENTER;
        $callTip->status = Tip::STATUS_UNDER_INVESTIGATION;
        $callTip->dispatch_to = 'woreda';
        $callTip->sub_city = 'Bole';
        $callTip->woreda = '01';

        $options = TipResource::getInvestigationStatusOptions($callTip, $coordinator);

        // Woreda Coordinator has authority to close or escalate to Sub-City
        $this->assertArrayHasKey(Tip::STATUS_CLOSED, $options);
        $this->assertArrayHasKey(Tip::STATUS_ESCALATED_TO_SUB_CITY, $options);
    }

    public function test_subcity_cannot_escalate_to_itself(): void
    {
        $supervisor = $this->createMockUserWithRole(501, 'Sub-City Supervisor', 'supervisor');
        $this->actingAs($supervisor);

        $callTip = new Tip();
        $callTip->tip_source = Tip::SOURCE_CALL_CENTER;
        // Tip is ALREADY escalated to Sub-City!
        $callTip->status = Tip::STATUS_ESCALATED_TO_SUB_CITY;
        $callTip->dispatch_to = 'sub_city';
        $callTip->sub_city = 'Bole';
        $callTip->woreda = '01';

        $options = TipResource::getInvestigationStatusOptions($callTip, $supervisor);

        // Sub-City CANNOT escalate to Sub-City (cannot send to itself!)
        $this->assertArrayNotHasKey(Tip::STATUS_ESCALATED_TO_SUB_CITY, $options, 'Sub-City cannot escalate to itself');

        // Sub-City CAN dispatch down to Woreda or escalate to Head Office or close
        $this->assertArrayHasKey(Tip::STATUS_DISPATCHED, $options);
        $this->assertArrayHasKey(Tip::STATUS_ESCALATED_TO_HEAD_OFFICE, $options);
        $this->assertArrayHasKey(Tip::STATUS_CLOSED, $options);
    }
}
