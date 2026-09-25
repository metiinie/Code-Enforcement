<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\DailyShiftReport;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Shift;
use App\Models\ShiftAssignment;
use App\Models\ShiftSwap;
use App\Models\User;
use App\Support\EthiopianTime;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ShiftManagementFeatureTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::role('super_admin')->first();
        if (! $this->superAdmin) {
            $this->superAdmin = User::factory()->create();
            $this->superAdmin->assignRole('super_admin');
        }
    }

    protected function createEmployee(string $suffix = '1'): Employee
    {
        $base = Employee::first();
        if ($base) {
            $emp = $base->replicate();
            $emp->user_id = User::factory()->create()->id;
            $emp->employee_id = 'EMP-'.strtoupper(uniqid());
            $emp->email = 'emp_'.uniqid().'@example.com';
            $emp->national_id = 'NID-'.strtoupper(uniqid());
            $emp->status = 'active';
            $emp->first_name_am = 'ባለሙያ '.$suffix;
            $emp->first_name_en = 'Officer '.$suffix;
            $emp->save();

            return $emp;
        }

        $subCity = \App\Models\SubCity::first() ?? \App\Models\SubCity::create(['name_am' => 'ቂርቆስ', 'name_en' => 'Kirkos', 'name_om' => 'Qirqoos']);
        $woreda = \App\Models\Woreda::where('sub_city_id', $subCity->id)->first() ?? \App\Models\Woreda::create([
            'name_am' => 'ወረዳ 01',
            'name_en' => 'Woreda 01',
            'name_om' => 'Aanaa 01',
            'sub_city_id' => $subCity->id,
        ]);

        return Employee::create([
            'user_id' => User::factory()->create()->id,
            'employee_id' => 'EMP-'.strtoupper(uniqid()),
            'first_name_am' => 'ተስፋዬ '.$suffix,
            'last_name_am' => 'በቀለ',
            'first_name_en' => 'Tesfaye '.$suffix,
            'last_name_en' => 'Bekele',
            'gender' => 'male',
            'age' => 30,
            'email' => 'officer_'.uniqid().'@example.com',
            'phone' => '0911'.rand(100000, 999999),
            'sub_city_id' => $subCity->id,
            'woreda_id' => $woreda->id,
            'position' => 'Officer',
            'employee_type' => 'para_military_officer',
            'salary' => 10000,
            'hire_date' => '2022-01-01',
            'birth_date' => '1994-01-01',
            'birthplace' => 'አዲስ አበባ',
            'education_level' => 'degree',
            'national_id' => 'NID-'.strtoupper(uniqid()),
            'status' => 'active',
        ]);
    }

    protected function createShift(string $name = 'ጠዋት ፈረቃ (Morning)'): Shift
    {
        return Shift::create([
            'name' => $name,
            'start_eth' => '01:45',
            'start_cycle' => EthiopianTime::CYCLE_DAY,
            'end_eth' => '07:00',
            'end_cycle' => EthiopianTime::CYCLE_DAY,
            'is_active' => true,
            'description' => 'የጠዋት የቁጥጥር ስራ',
        ]);
    }

    protected function createShiftAssignment(Employee $emp, Shift $shift): ShiftAssignment
    {
        return ShiftAssignment::create([
            'employee_id' => $emp->id,
            'shift_id' => $shift->id,
            'assigned_date' => today(),
            'end_date' => today()->addDays(30),
            'block' => 'Zone-A',
            'specific_place' => 'መርካቶ አደባባይ',
            'description' => 'ህገወጥ ንግድ መቆጣጠር',
            'status' => 'scheduled',
        ]);
    }

    public function test_super_admin_can_access_all_shift_management_pages(): void
    {
        $endpoints = [
            '/admin/shifts',
            '/admin/shifts/create',
            '/admin/shift-assignments',
            '/admin/shift-assignments/create',
            '/admin/attendances',
            '/admin/attendances/create',
            '/admin/shift-swaps',
            '/admin/shift-swaps/create',
            '/admin/leave-requests',
            '/admin/leave-requests/create',
            '/admin/shift-reports',
            '/admin/shift-reports/create',
        ];

        foreach ($endpoints as $url) {
            $response = $this->actingAs($this->superAdmin)->get($url);
            $response->assertSuccessful("Failed asserting that super admin can access {$url}");
        }
    }

    public function test_shift_types_and_cycles_creation(): void
    {
        $morningShift = Shift::create([
            'name' => 'Morning Shift (1:45 - 7:00)',
            'start_eth' => '01:45',
            'start_cycle' => EthiopianTime::CYCLE_DAY,
            'end_eth' => '07:00',
            'end_cycle' => EthiopianTime::CYCLE_DAY,
            'is_active' => true,
        ]);

        $afternoonShift = Shift::create([
            'name' => 'Afternoon Shift (7:00 - 12:45)',
            'start_eth' => '07:00',
            'start_cycle' => EthiopianTime::CYCLE_DAY,
            'end_eth' => '12:45',
            'end_cycle' => EthiopianTime::CYCLE_EVENING,
            'is_active' => true,
        ]);

        $nightShift = Shift::create([
            'name' => 'Night Shift (12:45 - 4:00)',
            'start_eth' => '12:45',
            'start_cycle' => EthiopianTime::CYCLE_EVENING,
            'end_eth' => '04:00',
            'end_cycle' => EthiopianTime::CYCLE_EVENING,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('shifts', ['id' => $morningShift->id, 'is_active' => 1]);
        $this->assertDatabaseHas('shifts', ['id' => $afternoonShift->id, 'start_cycle' => EthiopianTime::CYCLE_DAY]);
        $this->assertDatabaseHas('shifts', ['id' => $nightShift->id, 'end_cycle' => EthiopianTime::CYCLE_EVENING]);
    }

    public function test_shift_assignment_and_muster_roll_readiness_recording(): void
    {
        $employee = $this->createEmployee('Muster');
        $shift = $this->createShift();
        $assignment = $this->createShiftAssignment($employee, $shift);

        $this->assertDatabaseHas('shift_assignments', [
            'id' => $assignment->id,
            'employee_id' => $employee->id,
            'block' => 'Zone-A',
        ]);

        // Simulate supervisor completing muster roll readiness check
        $attendance = Attendance::firstOrCreateForShiftAssignmentToday($assignment);
        $attendance->remarks = 'Readiness muster verified: uniform, badge, penalty pad, warning booklet, baton.';
        $attendance->save();

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'shift_assignment_id' => $assignment->id,
            'employee_id' => $employee->id,
        ]);
        $this->assertStringContainsString('Readiness muster verified', $attendance->fresh()->remarks);
    }

    public function test_attendance_status_calculation(): void
    {
        $employee = $this->createEmployee('Attendance');
        $shift = Shift::create([
            'name' => 'All Day Shift',
            'start_eth' => '01:00',
            'start_cycle' => EthiopianTime::CYCLE_DAY,
            'end_eth' => '12:00',
            'end_cycle' => EthiopianTime::CYCLE_EVENING,
            'is_active' => true,
        ]);
        $assignment = $this->createShiftAssignment($employee, $shift);

        $attendance = Attendance::firstOrCreateForShiftAssignmentToday($assignment);
        $this->assertEquals(Attendance::STATUS_PENDING, $attendance->attendance_status);

        // Check-in
        $attendance->check_in = now('Africa/Addis_Ababa');
        $attendance->check_in_location = 'Megenagna Post';
        $attendance->calculateAttendanceStatus();
        $attendance->save();

        $this->assertNotNull($attendance->fresh()->check_in);
        $this->assertContains($attendance->fresh()->attendance_status, [
            Attendance::STATUS_PRESENT,
            Attendance::STATUS_LATE,
        ]);
    }

    public function test_shift_swap_approval_and_automatic_reassignment(): void
    {
        $officerFrom = $this->createEmployee('From');
        $officerTo = $this->createEmployee('To');
        $shift = $this->createShift();
        $assignment = $this->createShiftAssignment($officerFrom, $shift);

        $swap = ShiftSwap::create([
            'employee_from' => $officerFrom->id,
            'employee_to' => $officerTo->id,
            'shift_assignment_id' => $assignment->id,
            'status' => 'pending',
            'reason' => 'የግል ጉዳይ ስላለብኝ ፈረቃ መለዋወጥ እፈልጋለሁ።',
        ]);

        $this->assertDatabaseHas('shift_swaps', ['id' => $swap->id, 'status' => 'pending']);

        // Approve swap
        $swap->status = 'approved';
        $swap->approved_by = $this->superAdmin->id;
        $swap->save();

        // Verify observer transferred assignment to officerTo
        $this->assertEquals($officerTo->id, $assignment->fresh()->employee_id);
    }

    public function test_shift_swap_created_directly_as_approved_reassigns_shift(): void
    {
        $officerFrom = $this->createEmployee('FromDirect');
        $officerTo = $this->createEmployee('ToDirect');
        $shift = $this->createShift('Night Direct Shift');
        $assignment = $this->createShiftAssignment($officerFrom, $shift);

        $swap = ShiftSwap::create([
            'employee_from' => $officerFrom->id,
            'employee_to' => $officerTo->id,
            'shift_assignment_id' => $assignment->id,
            'status' => 'approved',
            'approved_by' => $this->superAdmin->id,
            'reason' => 'Direct approved shift swap.',
        ]);

        $this->assertEquals($officerTo->id, $assignment->fresh()->employee_id);
    }

    public function test_mutual_shift_swap_exchanges_assignments_between_two_assigned_officers(): void
    {
        $officerA = $this->createEmployee('MutualA');
        $officerB = $this->createEmployee('MutualB');
        $shiftA = $this->createShift('Morning Shift Mutual');
        $shiftB = $this->createShift('Night Shift Mutual');

        $assignmentA = $this->createShiftAssignment($officerA, $shiftA);
        $assignmentB = $this->createShiftAssignment($officerB, $shiftB);

        $swap = ShiftSwap::create([
            'employee_from' => $officerA->id,
            'employee_to' => $officerB->id,
            'shift_assignment_id' => $assignmentA->id,
            'status' => 'approved',
            'approved_by' => $this->superAdmin->id,
            'reason' => 'Mutual swap between two officers.',
        ]);

        // Officer A should now have Officer B's assignment (Assignment B)
        $this->assertEquals($officerA->id, $assignmentB->fresh()->employee_id);
        // Officer B should now have Officer A's assignment (Assignment A)
        $this->assertEquals($officerB->id, $assignmentA->fresh()->employee_id);
    }

    public function test_leave_request_approval_and_employee_status_synchronization(): void
    {
        $employee = $this->createEmployee('Leave');
        $this->assertEquals('active', $employee->status);

        $leave = LeaveRequest::create([
            'employee_id' => $employee->id,
            'leave_type' => 'annual',
            'start_date' => today(),
            'end_date' => today()->addDays(5),
            'reason' => 'ዓመታዊ እረፍት',
            'status' => LeaveRequest::STATUS_PENDING,
        ]);

        $this->assertDatabaseHas('leave_requests', ['id' => $leave->id, 'status' => 'pending']);

        // Approve leave
        $leave->status = LeaveRequest::STATUS_APPROVED;
        $leave->reviewed_by = $this->superAdmin->id;
        $leave->reviewed_at = now();
        $leave->review_note = 'የተፈቀደ';
        $leave->save();

        // Verify employee status automatically changed to on_leave
        $this->assertEquals('on_leave', $employee->fresh()->status);
    }

    public function test_daily_shift_report_creation_and_metrics(): void
    {
        $employee = $this->createEmployee('Reporter');
        $shift = $this->createShift();
        $assignment = $this->createShiftAssignment($employee, $shift);

        $report = DailyShiftReport::create([
            'employee_id' => $employee->id,
            'shift_assignment_id' => $assignment->id,
            'report_text' => 'የዛሬ ውሎ በተሳካ ሁኔታ ተጠናቋል። በዞን ሀ የተደረገ ቁጥጥር እና የደንብ ማስከበር ስራ።',
            'incident_count' => 3,
            'penalty_count' => 5,
            'submitted_at' => now('Africa/Addis_Ababa'),
        ]);

        $this->assertDatabaseHas('daily_shift_reports', [
            'id' => $report->id,
            'employee_id' => $employee->id,
            'shift_assignment_id' => $assignment->id,
            'incident_count' => 3,
            'penalty_count' => 5,
        ]);

        $this->assertEquals($employee->id, $report->employee->id);
        $this->assertEquals($assignment->id, $report->shiftAssignment->id);
    }

    public function test_admin_can_access_shifts_and_assignments_without_role_exception(): void
    {
        $admin = User::role('admin')->first() ?? User::factory()->create()->assignRole('admin');

        $response = $this->actingAs($admin)->get('/admin/shifts');
        $response->assertSuccessful();

        $response = $this->actingAs($admin)->get('/admin/shift-assignments');
        $response->assertSuccessful();
    }

    public function test_supervisor_can_access_shifts_and_assignments_without_role_exception(): void
    {
        $supervisor = User::role('supervisor')->first() ?? User::factory()->create()->assignRole('supervisor');

        $response = $this->actingAs($supervisor)->get('/admin/shifts');
        $response->assertSuccessful();

        $response = $this->actingAs($supervisor)->get('/admin/shift-assignments');
        $response->assertSuccessful();

        $response = $this->actingAs($supervisor)->get('/admin/attendances');
        $response->assertSuccessful();
    }

    public function test_officer_can_access_attendances_page_and_render_widgets(): void
    {
        $officer = User::role('field_officer')->first() ?? User::factory()->create()->assignRole('field_officer');

        $response = $this->actingAs($officer)->get('/admin/attendances');
        $response->assertSuccessful();
    }

    public function test_check_in_and_check_out_attendance_flow_for_officer_and_supervisor(): void
    {
        $employee = $this->createEmployee('CheckInOut');
        $shift = $this->createShift();
        $assignment = $this->createShiftAssignment($employee, $shift);

        $supervisor = User::role('supervisor')->first();
        \Illuminate\Support\Facades\Auth::login($supervisor);

        // Verify supervisor and admin can manage attendance for assignment
        $this->assertTrue(
            \App\Filament\Resources\ShiftAssignmentResource::canUserManageAttendanceFor($assignment)
        );

        // Record check-in
        $attendance = Attendance::firstOrNewForShiftAssignmentToday($assignment);
        $attendance->check_in = \Illuminate\Support\Carbon::now('Africa/Addis_Ababa');
        $attendance->save();

        $this->assertNotNull($attendance->fresh()->check_in);
        $this->assertContains($attendance->fresh()->attendance_status, [
            Attendance::STATUS_PRESENT,
            Attendance::STATUS_LATE,
        ]);

        // Record check-out
        $attendance->check_out = \Illuminate\Support\Carbon::now('Africa/Addis_Ababa')->addHours(6);
        $attendance->save();

        $this->assertNotNull($attendance->fresh()->check_out);
    }

    public function test_create_shift_assignment_options_include_unassigned_hr_employee_without_user_account(): void
    {
        $supervisor = User::role('supervisor')->first() ?? User::factory()->create()->assignRole('supervisor');
        $geo = \App\Filament\Resources\ShiftAssignmentResource::resolveSupervisorGeography($supervisor);

        $subCityId = $geo['sub_city_id'] ?? \App\Helpers\JurisdictionHelper::getSubCityId($supervisor);
        $woredaId = $geo['woreda_id'] ?? \App\Helpers\JurisdictionHelper::getWoredaId($supervisor);

        // Create an employee in HR module with user_id = null (unassigned)
        $unassignedOfficer = Employee::create([
            'user_id' => null,
            'employee_id' => 'EMP-HR-'.strtoupper(uniqid()),
            'first_name_am' => 'አዲስ',
            'last_name_am' => 'ሰራተኛ',
            'first_name_en' => 'Addis',
            'last_name_en' => 'Officer',
            'gender' => 'male',
            'age' => 28,
            'email' => 'addis_'.uniqid().'@example.com',
            'phone' => '0911'.rand(100000, 999999),
            'sub_city_id' => $subCityId,
            'woreda_id' => $woredaId,
            'position' => 'Officer',
            'employee_type' => 'para_military_officer',
            'salary' => 12000,
            'hire_date' => '2024-01-01',
            'birth_date' => '1996-01-01',
            'birthplace' => 'አዲስ አበባ',
            'education_level' => 'degree',
            'national_id' => 'NID-'.strtoupper(uniqid()),
            'status' => 'active',
        ]);

        \Livewire\Livewire::actingAs($supervisor);
        $test = \Livewire\Livewire::test(\App\Filament\Resources\ShiftAssignmentResource\Pages\CreateShiftAssignment::class);
        $test->assertSuccessful();

        $schema = $test->instance()->getSchema('form');
        $select = $schema->getComponent('employee_id');
        $options = $select->getOptions();

        $this->assertArrayHasKey($unassignedOfficer->id, $options);
    }

    public function test_create_shift_assignment_shows_as_assigned_in_supervisor_roster(): void
    {
        $supervisor = User::role('supervisor')->first() ?? User::factory()->create()->assignRole('supervisor');
        $geo = \App\Filament\Resources\ShiftAssignmentResource::resolveSupervisorGeography($supervisor);

        $subCityId = $geo['sub_city_id'] ?? \App\Helpers\JurisdictionHelper::getSubCityId($supervisor);
        $woredaId = $geo['woreda_id'] ?? \App\Helpers\JurisdictionHelper::getWoredaId($supervisor);

        $employee = Employee::create([
            'user_id' => null,
            'employee_id' => 'EMP-TEST-'.strtoupper(uniqid()),
            'first_name_am' => 'ፈታሽ',
            'last_name_am' => 'መኮንን',
            'first_name_en' => 'Tester',
            'last_name_en' => 'Officer',
            'gender' => 'male',
            'age' => 29,
            'email' => 'tester_'.uniqid().'@example.com',
            'phone' => '0911'.rand(100000, 999999),
            'sub_city_id' => $subCityId,
            'woreda_id' => $woredaId,
            'position' => 'Officer',
            'employee_type' => 'para_military_officer',
            'salary' => 12000,
            'hire_date' => '2024-01-01',
            'birth_date' => '1995-01-01',
            'birthplace' => 'አዲስ አበባ',
            'education_level' => 'degree',
            'national_id' => 'NID-'.strtoupper(uniqid()),
            'status' => 'active',
        ]);

        $shift = $this->createShift('Night Patrol');

        // Mount create page with NO employee_id (clicked Create Shift Assignment from navigation)
        \Livewire\Livewire::actingAs($supervisor);
        $test = \Livewire\Livewire::test(\App\Filament\Resources\ShiftAssignmentResource\Pages\CreateShiftAssignment::class);
        $test->assertSuccessful();

        // Verify status is pre-filled as 'scheduled'
        $this->assertEquals('scheduled', $test->get('data.status'));

        // Assign starting tomorrow
        $tomorrow = \Illuminate\Support\Carbon::now('Africa/Addis_Ababa')->addDay()->toDateString();
        $test->fillForm([
            'employee_id' => $employee->id,
            'shift_id' => $shift->id,
            'block' => 'Block 2',
            'description' => 'Test assignment patrol',
            'specific_place' => 'Zone A',
            'assigned_date' => $tomorrow,
        ]);

        $test->call('create');
        $test->assertHasNoFormErrors();

        // Query the supervisor roster
        \Illuminate\Support\Facades\Auth::login($supervisor);
        $rosterRecord = \App\Filament\Resources\ShiftAssignmentResource::getEloquentQuery()
            ->where('employees.id', $employee->id)
            ->first();

        $this->assertNotNull($rosterRecord);
        $this->assertEquals('assigned', $rosterRecord->status);
        $this->assertEquals($shift->id, $rosterRecord->shift_id);
    }

    public function test_admin_can_view_employee_record_and_infolist(): void
    {
        $employee = $this->createEmployee('ViewTest');
        $response = $this->actingAs($this->superAdmin)->get("/admin/employees/{$employee->id}");
        $response->assertSuccessful();
    }
}

