<?php

namespace App\Filament\Resources\ShiftSwapResource\Pages;

use App\Models\ShiftSwap;
use App\Filament\Resources\ShiftSwapResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateShiftSwap extends CreateRecord
{
    protected static string $resource = ShiftSwapResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $assignmentId = (int) ($data['shift_assignment_id'] ?? 0);
        if ($assignmentId && ShiftSwap::query()->where('shift_assignment_id', $assignmentId)->where('status', 'pending')->exists()) {
            throw ValidationException::withMessages([
                'shift_assignment_id' => __('There is already a pending swap request for this shift.'),
            ]);
        }
        if (in_array($data['status'] ?? '', ['approved', 'rejected']) && empty($data['approved_by'])) {
            $data['approved_by'] = auth()->id();
        }

        if (($data['status'] ?? '') === 'approved' && $assignmentId) {
            $assignment = \App\Models\ShiftAssignment::query()->find($assignmentId);
            $employeeTo = (int) ($data['employee_to'] ?? 0);
            if ($assignment && $employeeTo) {
                $conflict = \App\Models\ShiftAssignment::query()
                    ->where('employee_id', $employeeTo)
                    ->whereDate('assigned_date', $assignment->assigned_date)
                    ->where('id', '!=', $assignment->id)
                    ->exists();
                if ($conflict) {
                    throw ValidationException::withMessages([
                        'status' => __('The receiving employee already has a shift assigned on this date.'),
                    ]);
                }
            }
        }

        return $data;
    }
}
