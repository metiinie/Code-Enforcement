<?php

namespace Tests\Feature;

use App\Filament\Resources\ConfiscatedAssetResource;
use App\Filament\Resources\ConfiscatedAssetResource\Pages\CreateConfiscatedAsset;
use App\Models\ConfiscatedAsset;
use App\Models\SubCity;
use App\Models\User;
use App\Models\ViolationRecord;
use App\Models\ViolationType;
use App\Models\Violator;
use App\Models\Woreda;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class IllegalAssetManagementLifecycleTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected User $fieldOfficer;
    protected User $storekeeper;
    protected SubCity $subCity;
    protected Woreda $woreda;
    protected ViolationRecord $violationRecord;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subCity = SubCity::first() ?? SubCity::create([
            'code' => 1,
            'name_am' => 'ቦሌ',
            'name_en' => 'Bole',
        ]);

        $this->woreda = Woreda::where('sub_city_id', $this->subCity->id)->first() ?? Woreda::create([
            'sub_city_id' => $this->subCity->id,
            'code' => 1,
            'name_am' => 'ወረዳ 01',
            'name_en' => 'Woreda 01',
        ]);

        Role::findOrCreate('admin', 'web');
        $fieldOfficerRole = Role::findOrCreate('field_officer', 'web');
        $seizePermission = \Spatie\Permission\Models\Permission::findOrCreate('seize_assets', 'web');
        $fieldOfficerRole->givePermissionTo($seizePermission);
        Role::findOrCreate('supervisor', 'web');

        $this->admin = User::factory()->create([
            'email' => 'admin_asset_' . uniqid() . '@test.et',
            'sub_city_id' => $this->subCity->id,
        ]);
        $this->admin->assignRole('admin');

        $this->fieldOfficer = User::factory()->create([
            'email' => 'officer_asset_' . uniqid() . '@test.et',
            'sub_city_id' => $this->subCity->id,
        ]);
        $this->fieldOfficer->assignRole('field_officer');

        $this->storekeeper = User::factory()->create([
            'email' => 'store_asset_' . uniqid() . '@test.et',
            'sub_city_id' => $this->subCity->id,
        ]);
        $this->storekeeper->assignRole('supervisor');

        $violationType = ViolationType::first();
        if (! $violationType) {
            $schedule = \App\Models\PenaltySchedule::first() ?? \App\Models\PenaltySchedule::create([
                'name_am' => 'መደበኛ ደንብ',
                'name_en' => 'Standard Regulation',
                'level' => 1,
                'is_active' => true,
            ]);
            $violationType = ViolationType::create([
                'penalty_schedule_id' => $schedule->id,
                'code' => 'VT-STREET',
                'name_am' => 'ህገ-ወጥ ንግድ',
                'name_en' => 'Street Vending',
                'fine_amount' => 1500,
                'is_active' => true,
            ]);
        }

        $violator = Violator::firstOrCreate(
            ['phone' => '0911223344'],
            [
                'full_name_am' => 'ተጠርጣሪ ነጋዴ',
                'full_name_en' => 'Suspect Trader',
                'sub_city_id' => $this->subCity->id,
                'woreda_id' => $this->woreda->id,
                'type' => 'individual',
            ]
        );

        $this->violationRecord = ViolationRecord::create([
            'violator_id' => $violator->id,
            'violation_type_id' => $violationType->id,
            'sub_city_id' => $this->subCity->id,
            'woreda_id' => $this->woreda->id,
            'specific_location' => 'Bole Medhanialem',
            'violation_date' => now()->toDateString(),
            'reported_by' => $this->fieldOfficer->id,
            'status' => 'open',
            'action_taken' => 'confiscation',
            'investigation_notes' => 'Seized contraband goods during market enforcement',
        ]);
    }

    public function test_activity_1_asset_registration(): void
    {
        $asset = ConfiscatedAsset::create([
            'violation_record_id' => $this->violationRecord->id,
            'description' => 'Contraband electronic appliances',
            'quantity' => 12,
            'unit' => 'pcs',
            'is_perishable' => false,
            'seizure_receipt_number' => 'REC-2026-TEST-001',
            'seized_date' => now()->toDateString(),
            'seized_by' => $this->fieldOfficer->id,
            'status' => 'seized',
        ]);

        $this->assertDatabaseHas('confiscated_assets', [
            'id' => $asset->id,
            'seizure_receipt_number' => 'REC-2026-TEST-001',
            'status' => 'seized',
            'quantity' => 12,
            'is_perishable' => false,
        ]);

        $this->assertEquals($this->violationRecord->id, $asset->violationRecord->id);
        $this->assertEquals($this->fieldOfficer->id, $asset->seizedByUser->id);
    }

    public function test_activity_2_asset_handover_and_deadline_calculation(): void
    {
        $asset = ConfiscatedAsset::create([
            'violation_record_id' => $this->violationRecord->id,
            'description' => 'Unlicensed construction timber',
            'quantity' => 50,
            'unit' => 'beams',
            'is_perishable' => false,
            'seizure_receipt_number' => 'REC-2026-TEST-002',
            'seized_date' => now()->toDateString(),
            'seized_by' => $this->fieldOfficer->id,
            'status' => 'seized',
        ]);

        // Hand over to storekeeper
        $asset->markHandedOver($this->storekeeper->id);

        $asset->refresh();
        $this->assertEquals('handed_over', $asset->status);
        $this->assertEquals($this->storekeeper->id, $asset->received_by);
        $this->assertNotNull($asset->handover_date);
        $this->assertNotNull($asset->transfer_deadline);
        // 3-day deadline for non-perishable
        $this->assertEquals(now()->addDays(3)->toDateString(), $asset->transfer_deadline->toDateString());
    }

    public function test_activity_3_asset_estimation(): void
    {
        $asset = ConfiscatedAsset::create([
            'violation_record_id' => $this->violationRecord->id,
            'description' => 'Confiscated power generators',
            'quantity' => 2,
            'unit' => 'units',
            'is_perishable' => false,
            'seizure_receipt_number' => 'REC-2026-TEST-003',
            'seized_date' => now()->toDateString(),
            'seized_by' => $this->fieldOfficer->id,
            'status' => 'handed_over',
            'received_by' => $this->storekeeper->id,
            'handover_date' => now()->toDateString(),
        ]);

        // Appraise valuation
        $asset->recordEstimation(150000.00);

        $asset->refresh();
        $this->assertEquals('estimated', $asset->status);
        $this->assertEquals(150000.00, (float) $asset->estimated_value);
        $this->assertEquals(now()->toDateString(), $asset->estimation_date->toDateString());
    }

    public function test_activity_4_asset_transfer_to_subcity_depot(): void
    {
        $asset = ConfiscatedAsset::create([
            'violation_record_id' => $this->violationRecord->id,
            'description' => 'Impounded metal scaffolding',
            'quantity' => 20,
            'unit' => 'sets',
            'is_perishable' => false,
            'seizure_receipt_number' => 'REC-2026-TEST-004',
            'seized_date' => now()->toDateString(),
            'seized_by' => $this->fieldOfficer->id,
            'status' => 'estimated',
            'estimated_value' => 80000.00,
        ]);

        // Transfer to sub-city depot
        $asset->markTransferred($this->subCity->id);

        $asset->refresh();
        $this->assertEquals('transferred', $asset->status);
        $this->assertEquals($this->subCity->id, $asset->transferred_to_sub_city_id);
        $this->assertEquals(now()->toDateString(), $asset->transferred_date->toDateString());
    }

    public function test_activity_5_asset_sale_with_60_40_revenue_split(): void
    {
        $asset = ConfiscatedAsset::create([
            'violation_record_id' => $this->violationRecord->id,
            'description' => 'Confiscated audio sound systems',
            'quantity' => 5,
            'unit' => 'sets',
            'is_perishable' => false,
            'seizure_receipt_number' => 'REC-2026-TEST-005',
            'seized_date' => now()->toDateString(),
            'seized_by' => $this->fieldOfficer->id,
            'status' => 'transferred',
            'estimated_value' => 100000.00,
            'transferred_to_sub_city_id' => $this->subCity->id,
        ]);

        // Auction/sale at 120,000 ETB
        $asset->recordSale(120000.00);

        $asset->refresh();
        $this->assertEquals('sold', $asset->status);
        $this->assertEquals(120000.00, (float) $asset->sold_amount);
        $this->assertEquals(now()->toDateString(), $asset->sold_date->toDateString());

        // 60% Authority / 40% City Finance (Regulation 150/2023 Art. 28)
        $this->assertEquals(72000.00, (float) $asset->authority_share);
        $this->assertEquals(48000.00, (float) $asset->city_finance_share);
        $this->assertEquals(120000.00, (float) ($asset->authority_share + $asset->city_finance_share));
    }

    public function test_activity_5_alternative_asset_disposal(): void
    {
        $asset = ConfiscatedAsset::create([
            'violation_record_id' => $this->violationRecord->id,
            'description' => 'Hazardous expired chemicals',
            'quantity' => 10,
            'unit' => 'liters',
            'is_perishable' => true,
            'seizure_receipt_number' => 'REC-2026-TEST-006',
            'seized_date' => now()->toDateString(),
            'seized_by' => $this->fieldOfficer->id,
            'status' => 'estimated',
            'estimated_value' => 0.00,
        ]);

        $asset->recordDisposal('Safe incineration by joint environmental protection committee');

        $asset->refresh();
        $this->assertEquals('disposed', $asset->status);
        $this->assertEquals('Safe incineration by joint environmental protection committee', $asset->disposal_reason);
        $this->assertEquals(now()->toDateString(), $asset->disposed_date->toDateString());
    }

    public function test_overdue_transfer_detection(): void
    {
        $asset = ConfiscatedAsset::create([
            'violation_record_id' => $this->violationRecord->id,
            'description' => 'Delayed impounded vehicle parts',
            'quantity' => 1,
            'unit' => 'lot',
            'is_perishable' => false,
            'seizure_receipt_number' => 'REC-2026-TEST-007',
            'seized_date' => now()->subDays(10)->toDateString(),
            'handover_date' => now()->subDays(9)->toDateString(),
            'transfer_deadline' => now()->subDays(6)->toDateString(),
            'transferred_date' => null,
            'seized_by' => $this->fieldOfficer->id,
            'status' => 'handed_over',
        ]);

        $this->assertTrue($asset->isTransferOverdue());

        // Marking as transferred resolves the overdue flag
        $asset->markTransferred($this->subCity->id);
        $asset->refresh();
        $this->assertFalse($asset->isTransferOverdue());
    }

    public function test_filament_resource_authorization_and_scoping(): void
    {
        $this->actingAs($this->admin);

        $asset = ConfiscatedAsset::create([
            'violation_record_id' => $this->violationRecord->id,
            'description' => 'Sample asset for filament test',
            'quantity' => 3,
            'unit' => 'pcs',
            'is_perishable' => false,
            'seizure_receipt_number' => 'REC-FIL-001',
            'seized_date' => now()->toDateString(),
            'seized_by' => $this->fieldOfficer->id,
            'status' => 'seized',
        ]);

        $this->assertTrue(ConfiscatedAssetResource::canViewAny());
        $this->assertTrue(ConfiscatedAssetResource::canCreate());
        $this->assertTrue(ConfiscatedAssetResource::canEdit($asset));
        $this->assertTrue(ConfiscatedAssetResource::canDelete($asset));

        // Navigation badge shows pending / urgent count
        $badge = ConfiscatedAssetResource::getNavigationBadge();
        $this->assertNotNull($badge);
        $this->assertGreaterThanOrEqual(1, (int) $badge);

        // Admin query sees all assets
        $adminQuery = ConfiscatedAssetResource::getEloquentQuery();
        $this->assertTrue($adminQuery->where('id', $asset->id)->exists());

        // Field officer can view, create, edit their own, but cannot delete
        $this->actingAs($this->fieldOfficer);
        $this->assertTrue(ConfiscatedAssetResource::canViewAny());
        $this->assertTrue(ConfiscatedAssetResource::canCreate());
        $this->assertTrue(ConfiscatedAssetResource::canEdit($asset));
        $this->assertFalse(ConfiscatedAssetResource::canDelete($asset));
    }

    public function test_create_confiscated_asset_form_page_renders_and_submits(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(CreateConfiscatedAsset::class)
            ->assertSuccessful()
            ->assertFormFieldExists('violation_record_id')
            ->assertFormFieldExists('description')
            ->assertFormFieldExists('quantity')
            ->assertFormFieldExists('status')
            ->fillForm([
                'violation_record_id' => $this->violationRecord->id,
                'description' => 'Tested impounded electronic equipment',
                'quantity' => 5,
                'unit' => 'pcs',
                'seized_date' => now()->toDateString(),
                'seized_by' => $this->fieldOfficer->id,
                'status' => 'seized',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('confiscated_assets', [
            'violation_record_id' => $this->violationRecord->id,
            'description' => 'Tested impounded electronic equipment',
            'quantity' => 5,
            'status' => 'seized',
        ]);
    }
}

