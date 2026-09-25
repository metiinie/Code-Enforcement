<?php

namespace App\Observers;

use App\Models\ShiftAssignment;
use App\Models\ShiftSwap;
use Illuminate\Support\Carbon;

class ShiftSwapObserver
{
    /**
     * When a swap is created directly with approved status, reassign the shift.
     */
    public function created(ShiftSwap $shiftSwap): void
    {
        if ($shiftSwap->status === 'approved') {
            $this->applySwap($shiftSwap);
        }
    }

    /**
     * When a swap is approved, reassign the shift to the new employee and update related attendance.
     * Prevents reverting an already approved or rejected swap.
     */
    public function updated(ShiftSwap $shiftSwap): void
    {
        $originalStatus = $shiftSwap->getOriginal('status');
        if (in_array($originalStatus, ['approved', 'rejected']) && $shiftSwap->status !== $originalStatus) {
            $v = \Illuminate\Support\Facades\Validator::make([], []);
            $v->errors()->add('status', __('Cannot change status after a swap has been approved or rejected.'));
            throw new \Illuminate\Validation\ValidationException($v);
        }

        if ($shiftSwap->status !== 'approved') {
            return;
        }

        $assignment = $shiftSwap->shiftAssignment;
        $needsReassignment = $assignment && $assignment->employee_id == $shiftSwap->employee_from;

        if (! $shiftSwap->wasChanged('status') && ! $needsReassignment) {
            return;
        }

        $this->applySwap($shiftSwap);
    }

    /**
     * Execute the shift swap reassigning the assignment and its attendances to the receiving employee.
     * When the receiving employee also has an active scheduled assignment, both assignments are mutually exchanged.
     */
    public function applySwap(ShiftSwap $shiftSwap): void
    {
        $assignment = $shiftSwap->shiftAssignment;
        if (! $assignment || $assignment->employee_id != $shiftSwap->employee_from) {
            return;
        }

        $employeeTo = $shiftSwap->employee_to;
        $employeeFrom = $shiftSwap->employee_from;
        $assignedDate = Carbon::parse($assignment->assigned_date);
        $endDate = Carbon::parse($assignment->end_date);

        // Check if the receiving employee already has a scheduled assignment in this period to exchange with:
        $overlappingAssignmentTo = ShiftAssignment::query()
            ->where('employee_id', $employeeTo)
            ->where('status', 'scheduled')
            ->where('id', '!=', $assignment->id)
            ->where(function ($q) use ($assignedDate, $endDate) {
                $q->whereBetween('assigned_date', [$assignedDate, $endDate])
                    ->orWhereBetween('end_date', [$assignedDate, $endDate])
                    ->orWhere(function ($sub) use ($assignedDate, $endDate) {
                        $sub->where('assigned_date', '<=', $assignedDate)
                            ->where('end_date', '>=', $endDate);
                    });
            })
            ->first();

        if ($overlappingAssignmentTo) {
            // Mutual two-way swap:
            \Illuminate\Support\Facades\DB::transaction(function () use ($assignment, $overlappingAssignmentTo, $employeeFrom, $employeeTo) {
                $driver = \Illuminate\Support\Facades\DB::getDriverName();
                if ($driver === 'mysql') {
                    \Illuminate\Support\Facades\DB::statement('SET FOREIGN_KEY_CHECKS=0');
                } elseif ($driver === 'sqlite') {
                    \Illuminate\Support\Facades\DB::statement('PRAGMA foreign_keys = OFF');
                }

                try {
                    // Park receiver's assignment temporarily to avoid unique(employee_id, assigned_date) collision
                    \Illuminate\Support\Facades\DB::table('shift_assignments')
                        ->where('id', $overlappingAssignmentTo->id)
                        ->update(['employee_id' => 0]);

                    // Assign giver's assignment to receiver
                    \Illuminate\Support\Facades\DB::table('shift_assignments')
                        ->where('id', $assignment->id)
                        ->update(['employee_id' => $employeeTo, 'updated_at' => now()]);

                    // Assign receiver's assignment to giver
                    \Illuminate\Support\Facades\DB::table('shift_assignments')
                        ->where('id', $overlappingAssignmentTo->id)
                        ->update(['employee_id' => $employeeFrom, 'updated_at' => now()]);
                } finally {
                    if ($driver === 'mysql') {
                        \Illuminate\Support\Facades\DB::statement('SET FOREIGN_KEY_CHECKS=1');
                    } elseif ($driver === 'sqlite') {
                        \Illuminate\Support\Facades\DB::statement('PRAGMA foreign_keys = ON');
                    }
                }
            });

            // Update attendances for both assignments
            $overlappingAssignmentTo->attendances()
                ->where('employee_id', $employeeTo)
                ->update(['employee_id' => $employeeFrom]);

            $assignment->attendances()
                ->where('employee_id', $employeeFrom)
                ->update(['employee_id' => $employeeTo]);
        } else {
            // One-way transfer: receiver was unassigned, now receives the shift:
            $assignment->employee_id = $employeeTo;
            $assignment->save();

            $assignment->attendances()
                ->where('employee_id', $employeeFrom)
                ->update(['employee_id' => $employeeTo]);
        }
    }
}
