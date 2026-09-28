<?php

namespace App\Services;

use App\Models\CaseUpdate;
use App\Models\Tip;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class TipWorkflowService
{
    public function submitCallTip(array $data, User $user): Tip
    {
        // ── Duplicate Call-Tip Detection (24h Window) ──
        $existing = Tip::where('created_at', '>=', now()->subHours(24))
            ->whereNotIn('status', [Tip::STATUS_CLOSED, Tip::STATUS_REJECTED, Tip::STATUS_FALSE_REPORT])
            ->where(function ($query) use ($data) {
                if (!empty($data['caller_phone'])) {
                    $query->where('caller_phone', $data['caller_phone'])
                        ->where('tip_type', $data['tip_type']);
                }

                if (!empty($data['sub_city']) && !empty($data['woreda'])) {
                    $query->orWhere(function ($sub) use ($data) {
                        $sub->where('sub_city', $data['sub_city'])
                            ->where('woreda', $data['woreda'])
                            ->where('tip_type', $data['tip_type']);
                        if (!empty($data['unique_place'])) {
                            $sub->where('unique_place', $data['unique_place']);
                        }
                    });
                }
            })
            ->first();

        if ($existing) {
            throw new \App\Exceptions\DuplicateSubmissionException(
                message: "ለዚህ አካባቢ ጥቆማ ዛሬ ቀደም ብሎ ተመዝግቧል (የጥቆማ ቁጥር: {$existing->tip_number})። / A call tip for this location and violation was already recorded today (Tip #{$existing->tip_number}).",
                existingReference: $existing->tip_number,
                type: 'tip',
                status: $existing->status,
                submittedAt: $existing->created_at?->toIso8601String()
            );
        }

        $hasEvidence = filled($data['evidence_description'] ?? null);

        return Tip::create([
            'description' => $data['description'],
            'caller_name' => $data['caller_name'] ?? null,
            'caller_phone' => $data['caller_phone'] ?? null,
            'sub_city' => $data['sub_city'],
            'woreda' => $data['woreda'],
            'unique_place' => $data['unique_place'] ?? null,
            'location' => $data['sub_city'] . ', Woreda ' . $data['woreda'] . ($data['unique_place'] ? ' (' . $data['unique_place'] . ')' : ''),
            'tip_type' => $data['tip_type'],
            'tip_type_other' => $data['tip_type_other'] ?? null,
            'urgency_level' => $data['urgency_level'],
            'suspect_name' => $data['suspect_name'] ?? null,
            'suspect_description' => $data['suspect_description'] ?? null,
            'evidence_description' => $data['evidence_description'] ?? null,
            'is_anonymous' => false,
            'has_evidence' => $hasEvidence,
            'is_ongoing' => false,
            'status' => Tip::STATUS_PENDING_SUPERVISOR_REVIEW,
            'tip_source' => Tip::SOURCE_CALL_CENTER,
            'created_by' => $user->id,
            'reporter_name' => $data['caller_name'] ?? null,
            'reporter_phone' => $data['caller_phone'] ?? null,
        ]);
    }

    public function reviewBySupervisor(Tip $tip, string $decision, ?string $comment = null): Tip
    {
        $this->ensureCallTip($tip);
        $this->ensureStatus($tip, [Tip::STATUS_PENDING_SUPERVISOR_REVIEW]);

        $tip->update([
            'status' => $decision === 'approve' ? Tip::STATUS_PENDING_DIRECTOR_REVIEW : Tip::STATUS_REJECTED,
            'supervisor_comment' => $comment,
            'supervisor_reviewed_at' => now(),
        ]);

        return $tip->refresh();
    }

    public function reviewByDirector(Tip $tip, string $decision, ?string $comment = null, ?string $dispatchTo = null): Tip
    {
        $this->ensureCallTip($tip);
        $this->ensureStatus($tip, [Tip::STATUS_PENDING_DIRECTOR_REVIEW, Tip::STATUS_ESCALATED_TO_HEAD_OFFICE]);

        $approved = $decision === 'approve';

        $tip->update([
            'status' => $approved ? Tip::STATUS_DISPATCHED : Tip::STATUS_REJECTED,
            'dispatch_to' => $approved ? ($dispatchTo ?? 'sub_city') : null,
            'director_comment' => $comment,
            'director_reviewed_at' => now(),
            'dispatched_at' => $approved ? now() : null,
            'investigation_status' => $approved ? Tip::STATUS_DISPATCHED : $tip->investigation_status,
        ]);

        return $tip->refresh();
    }

    public function investigateByDirector(Tip $tip, ?string $comment = null): Tip
    {
        $this->ensureCallTip($tip);
        $this->ensureStatus($tip, [Tip::STATUS_PENDING_DIRECTOR_REVIEW, Tip::STATUS_ESCALATED_TO_HEAD_OFFICE]);

        $tip->update([
            'status' => Tip::STATUS_UNDER_INVESTIGATION,
            'dispatch_to' => 'head_office',
            'director_comment' => $comment,
            'director_reviewed_at' => now(),
            'investigation_status' => Tip::STATUS_UNDER_INVESTIGATION,
        ]);

        return $tip->refresh();
    }

    public function updateInvestigation(Tip $tip, array $data, ?User $user = null): Tip
    {
        $this->ensureCallTip($tip);
        $this->ensureStatus($tip, [
            Tip::STATUS_DISPATCHED,
            Tip::STATUS_UNDER_INVESTIGATION,
            Tip::STATUS_CLOSED,
            Tip::STATUS_ESCALATED_TO_SUB_CITY,
            Tip::STATUS_ESCALATED_TO_HEAD_OFFICE,
        ]);

        $investigationStatus = $data['investigation_status'];
        $status = match ($investigationStatus) {
            Tip::STATUS_DISPATCHED => Tip::STATUS_DISPATCHED,
            Tip::STATUS_CLOSED => Tip::STATUS_CLOSED,
            Tip::STATUS_ESCALATED_TO_SUB_CITY => Tip::STATUS_ESCALATED_TO_SUB_CITY,
            Tip::STATUS_ESCALATED_TO_HEAD_OFFICE => Tip::STATUS_ESCALATED_TO_HEAD_OFFICE,
            default => Tip::STATUS_UNDER_INVESTIGATION,
        };

        if ($status === Tip::STATUS_DISPATCHED && ($data['dispatch_to'] ?? null) === 'woreda' && blank($tip->woreda)) {
            throw ValidationException::withMessages([
                'woreda' => 'This case must have a recorded woreda before it can be sent to a woreda office.',
            ]);
        }

        $tip->update([
            'status' => $status,
            'investigation_status' => $investigationStatus,
            'dispatch_to' => match ($status) {
                Tip::STATUS_DISPATCHED => $data['dispatch_to'] ?? ($tip->woreda ? 'woreda' : $tip->dispatch_to),
                Tip::STATUS_ESCALATED_TO_SUB_CITY => 'sub_city',
                Tip::STATUS_ESCALATED_TO_HEAD_OFFICE => 'head_office',
                default => $tip->dispatch_to,
            },
            'sub_city_notes' => $data['sub_city_notes'] ?? null,
            'closed_at' => $status === Tip::STATUS_CLOSED ? now() : null,
        ]);

        if ($user) {
            $attachments = array_values(array_filter((array) ($data['attachments'] ?? [])));
            $message = filled($data['sub_city_notes'] ?? null)
                ? $data['sub_city_notes']
                : 'Investigation status updated to ' . (Tip::getStatusLabels()[$investigationStatus] ?? str($investigationStatus)->replace('_', ' ')->title()->toString()) . '.';

            CaseUpdate::create([
                'caseable_id' => $tip->id,
                'caseable_type' => $tip->getMorphClass(),
                'user_id' => $user->id,
                'update_type' => 'investigation_note',
                'message' => $message,
                'attachments' => $attachments ?: null,
                'is_public' => false,
                'notify_complainant' => false,
            ]);
        }

        return $tip->refresh();
    }

    private function ensureCallTip(Tip $tip): void
    {
        if ($tip->tip_source !== Tip::SOURCE_CALL_CENTER) {
            throw new \App\Exceptions\UnallowedActionException(
                message: "ይህ የስራ ሂደት ለጥሪ ማዕከል ጥቆማዎች ብቻ የተፈቀደ ነው (የአሁኑ ምንጭ: '{$tip->tip_source}')። / This workflow is only permitted for call-center tips (Current source: '{$tip->tip_source}').",
                reasonCode: 'UNALLOWED_TIP_SOURCE',
                details: ['tip_source' => $tip->tip_source]
            );
        }
    }

    private function ensureStatus(Tip $tip, array $allowedStatuses): void
    {
        if (! in_array($tip->status, $allowedStatuses, true)) {
            $allowedLabels = implode(', ', array_map(fn($s) => Tip::getStatusLabels()[$s] ?? $s, $allowedStatuses));
            throw new \App\Exceptions\UnallowedActionException(
                message: "የጥቆማው የአሁን ሁኔታ '{$tip->status}' ነው። ወደ ተጠየቀው ሂደት ማዛወር አይቻልም። የተፈቀዱ ሁኔታዎች: {$allowedLabels} / The tip is currently '{$tip->status}' and cannot undergo this transition. Allowed states: {$allowedLabels}",
                reasonCode: 'UNALLOWED_STATUS_TRANSITION',
                details: [
                    'current_status' => $tip->status,
                    'allowed_statuses' => $allowedStatuses,
                ]
            );
        }
    }
}
