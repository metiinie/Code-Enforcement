<?php

namespace App\Domain\Complaints\Actions;

use App\Models\Complaint;

class TrackComplaintAction
{
    /**
     * @return array{complaint: Complaint, updates: \Illuminate\Database\Eloquent\Collection}|null
     */
    public function execute(string $ticketNumber): ?array
    {
        $complaint = Complaint::where('ticket_number', $ticketNumber)->first();

        if (! $complaint) {
            return null;
        }

        // Increment view counters
        $complaint->increment('view_count');
        $complaint->update(['last_viewed_by_complainant' => now()]);

        $updates = $complaint->updates()
            ->where('is_public', true)
            ->orderBy('created_at', 'desc')
            ->get();

        return [
            'complaint' => $complaint,
            'updates' => $updates,
        ];
    }
}
