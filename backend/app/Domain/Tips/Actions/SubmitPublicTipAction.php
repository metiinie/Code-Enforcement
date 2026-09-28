<?php

namespace App\Domain\Tips\Actions;

use App\Domain\Tips\DTOs\PublicTipData;
use App\Models\Tip;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SubmitPublicTipAction
{
    public function execute(PublicTipData $data): array
    {
        // ── Proactive Duplicate Detection (48-Hour Active Tip Window) ──
        $existing = Tip::where('created_at', '>=', now()->subHours(48))
            ->whereNotIn('status', [Tip::STATUS_CLOSED, Tip::STATUS_REJECTED, Tip::STATUS_FALSE_REPORT])
            ->where(function ($query) use ($data) {
                // Same reporter phone and tip type
                if (!empty($data->reporterPhone)) {
                    $query->where(function ($sub) use ($data) {
                        $sub->where('reporter_phone', $data->reporterPhone)
                            ->where('tip_type', $data->tipType);
                    });
                }

                // Same violation type and location
                if (!empty($data->location)) {
                    $query->orWhere(function ($sub) use ($data) {
                        $sub->where('tip_type', $data->tipType)
                            ->where('location', $data->location);
                        if (!empty($data->subCity)) {
                            $sub->where('sub_city', $data->subCity);
                        }
                    });
                }

                // Identical description
                if (!empty($data->description)) {
                    $query->orWhere(function ($sub) use ($data) {
                        $sub->where('tip_type', $data->tipType)
                            ->where('description', $data->description);
                    });
                }
            })
            ->first();

        if ($existing) {
            throw new \App\Exceptions\DuplicateSubmissionException(
                message: "ለዚህ አካባቢ ተመሳሳይ ጥቆማ ቀደም ሲል ተመዝግቧል (የመለያ ቁጥር: {$existing->tip_number})። ጥቆማው በደንብ ማስከበር ባለስልጣን በግምገማ ላይ ነው። / A tip regarding this violation and location was already submitted recently (Reference: {$existing->tip_number}). It is currently being reviewed.",
                existingReference: $existing->tip_number,
                type: 'tip',
                status: $existing->status,
                submittedAt: $existing->created_at?->toIso8601String()
            );
        }

        $storedFiles = [];

        foreach ($data->evidenceFiles as $file) {
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs(
                'tips/' . date('Y/m/d'),
                $filename,
                'public'
            );
            $storedFiles[] = $path;
        }

        $hasEvidence = !empty($storedFiles) || !empty($data->evidenceDescription);

        $tip = Tip::create([
            'tip_source' => Tip::SOURCE_PUBLIC,
            'tip_type' => $data->tipType,
            'tip_type_other' => $data->tipTypeOther,
            'location' => $data->location,
            'sub_city' => $data->subCity,
            'woreda' => $data->woreda,
            'specific_address' => $data->specificAddress,
            'description' => $data->description,
            'urgency_level' => $data->urgencyLevel,
            'reporter_name' => $data->reporterName,
            'reporter_email' => $data->reporterEmail,
            'reporter_phone' => $data->reporterPhone,
            'is_anonymous' => $data->isAnonymous,
            'suspect_name' => $data->suspectName,
            'suspect_description' => $data->suspectDescription,
            'suspect_vehicle' => $data->suspectVehicle,
            'suspect_company' => $data->suspectCompany,
            'has_evidence' => $hasEvidence,
            'evidence_description' => $data->evidenceDescription,
            'evidence_files' => !empty($storedFiles) ? $storedFiles : null,
            'is_ongoing' => $data->isOngoing,
            'status' => Tip::STATUS_PENDING,
        ]);

        $trackingUrl = null;
        if ($tip->is_anonymous && $tip->access_token) {
            $trackingUrl = route('tip.track.anonymous', ['token' => $tip->access_token]);
        }

        $this->dispatchConfirmationEmail($tip, $trackingUrl);

        return [
            'tip' => $tip,
            'tracking_url' => $trackingUrl,
        ];
    }

    protected function dispatchConfirmationEmail(Tip $tip, ?string $trackingUrl): void
    {
        if (empty($tip->reporter_email)) {
            return;
        }

        try {
            Mail::send(
                'emails.tip-confirmation',
                ['tip' => $tip, 'tracking_url' => $trackingUrl],
                function ($message) use ($tip) {
                    $message->to($tip->reporter_email)
                        ->subject('የምክር ማረጋገጫ - ቁጥር: ' . $tip->tip_number);
                }
            );

            Log::info('Tip confirmation email sent to: ' . $tip->reporter_email);
        } catch (\Throwable $e) {
            Log::error('Tip confirmation email sending failed: ' . $e->getMessage());
        }
    }
}
