<?php

namespace Tests\Unit;

use App\Filament\Resources\TipResource;
use App\Models\Tip;
use App\Models\User;
use Tests\TestCase;

class TipWorkflowGapsTest extends TestCase
{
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

        $user = new User();
        $user->id = 999;
        $user->name = 'Test Supervisor';
        // Assign role 'supervisor' via Spatie relation mock
        $user->setRelation('roles', collect([
            new class {
                public $name = 'supervisor';
            }
        ]));

        $this->actingAs($user);

        // Crucial test: Status is VERIFIED, should be assignable by supervisor!
        $this->assertTrue(
            TipResource::canRunAssignAction($tip),
            'Supervisor MUST be able to assign a verified public tip to field patrol'
        );
    }

    public function test_can_run_assign_action_allows_supervisor_on_pending_and_investigating_public_tips(): void
    {
        $user = new User();
        $user->id = 999;
        $user->name = 'Test Supervisor';
        $user->setRelation('roles', collect([
            new class {
                public $name = 'supervisor';
            }
        ]));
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
        $this->actingAs($regularUser);

        $this->assertFalse(TipResource::canRunAssignAction($tip));
    }
}
