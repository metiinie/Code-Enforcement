<?php

namespace App\Filament\Resources\ShiftAssignmentResource\Pages;

use App\Filament\Resources\ShiftAssignmentResource;
use App\Models\Employee;
use App\Models\ShiftAssignment;
use App\Support\EthiopianDate;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CreateShiftAssignment extends CreateRecord
{
    protected static string $resource = ShiftAssignmentResource::class;

    public function mount(): void
    {
        parent::mount();

        $start = Carbon::parse(EthiopianDate::todayGregorianInAddisAbaba());
        $end = $start->copy()->addDays(29);
        $employeeId = request()->integer('employee_id');

        $data = [
            'assigned_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'status' => 'scheduled',
        ];

        if ($employeeId) {
            $data['employee_id'] = $employeeId;
        }

        $this->form->fill($data);
    }

    protected function handleRecordCreation(array $data): Model
    {
        $data['assigned_by'] = Auth::id();
        $data['status'] = 'scheduled';

        $employee = Employee::query()->find($data['employee_id'] ?? null);
        $assignedDate = $data['assigned_date'] ?? now('Africa/Addis_Ababa');

        if ($employee?->isOnApprovedLeave($assignedDate)) {
            throw ValidationException::withMessages([
                'employee_id' => 'This employee is on approved leave for the selected assignment start date.',
            ]);
        }

        return ShiftAssignment::create($data);
    }
}
