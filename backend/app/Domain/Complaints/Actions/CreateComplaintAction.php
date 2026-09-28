<?php

namespace App\Domain\Complaints\Actions;

use App\Domain\Complaints\DTOs\ComplaintData;
use App\Models\Complaint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class CreateComplaintAction
{
    public function execute(ComplaintData $data): Complaint
    {
        // ── Proactive Duplicate Detection (48-Hour Active Incident Window) ──
        $existing = Complaint::where('created_at', '>=', now()->subHours(48))
            ->whereNotIn('status', ['resolved', 'closed', 'rejected'])
            ->where(function ($query) use ($data) {
                // Same reporter phone, same complaint type, and same sub-city or location
                if (!empty($data->phone)) {
                    $query->where(function ($sub) use ($data) {
                        $sub->where('phone', $data->phone)
                            ->where('complaint_type', $data->complaintType)
                            ->where(function ($inner) use ($data) {
                                if (!empty($data->subCityId)) {
                                    $inner->where('sub_city_id', $data->subCityId);
                                }
                                if (!empty($data->incidentLocation)) {
                                    $inner->orWhere('incident_location', $data->incidentLocation);
                                }
                            });
                    });
                }

                // Same contact email and same complaint type
                if (!empty($data->email)) {
                    $query->orWhere(function ($sub) use ($data) {
                        $sub->where('email', $data->email)
                            ->where('complaint_type', $data->complaintType);
                    });
                }

                // Same phone, incident date and incident location
                if (!empty($data->phone) && !empty($data->incidentDate) && !empty($data->incidentLocation)) {
                    $query->orWhere(function ($sub) use ($data) {
                        $sub->where('phone', $data->phone)
                            ->whereDate('incident_date', $data->incidentDate)
                            ->where('incident_location', $data->incidentLocation);
                    });
                }
            })
            ->first();

        if ($existing) {
            throw new \App\Exceptions\DuplicateSubmissionException(
                message: "ይህ አቤቱታ ቀደም ሲል የቀረበ ነው (ተመሳሳይ አቤቱታ ተመዝግቧል)። የቲኬት ቁጥርዎ: {$existing->ticket_number} ነው። እባክዎ በክትትል ገጽ ላይ ያለበትን ሁኔታ ይመልከቱ። / A complaint with matching details was already submitted recently. Existing ticket number: {$existing->ticket_number}. Please check tracking for status.",
                existingReference: $existing->ticket_number,
                type: 'complaint',
                status: $existing->status,
                submittedAt: $existing->created_at?->toIso8601String()
            );
        }

        $storedAttachments = [];

        foreach ($data->attachmentFiles as $file) {
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs(
                'complaints/' . date('Y/m/d'),
                $filename,
                'public'
            );
            $storedAttachments[] = $path;
        }

        $combinedDescription = !empty($data->subject)
            ? "[{$data->subject}]\n\n{$data->description}"
            : $data->description;

        $complaint = Complaint::create([
            'full_name' => $data->fullName,
            'email' => $data->email,
            'phone' => $data->phone,
            'id_number' => $data->idNumber,
            'address' => $data->address,
            'sub_city_id' => $data->subCityId,
            'woreda_id' => $data->woredaId,
            'complaint_type' => $data->complaintType,
            'complaint_type_other' => $data->complaintTypeOther,
            'incident_date' => $data->incidentDate,
            'incident_location' => $data->incidentLocation,
            'officer_name' => $data->officerName,
            'officer_badge' => $data->officerBadge,
            'description' => $combinedDescription,
            'evidence_description' => $data->evidenceDescription,
            'priority' => $data->priority,
            'confiscated_items' => $data->confiscatedItems,
            'confiscated_value' => $data->confiscatedValue,
            'confiscation_reason' => $data->confiscationReason,
            'confiscation_location' => $data->confiscationLocation,
            'is_anonymous' => $data->isAnonymous,
            'attachments' => !empty($storedAttachments) ? $storedAttachments : null,
            'status' => 'pending',
        ]);

        $this->dispatchConfirmationEmail($complaint);

        return $complaint;
    }

    protected function dispatchConfirmationEmail(Complaint $complaint): void
    {
        if (empty($complaint->email)) {
            return;
        }

        try {
            Mail::send(
                'emails.complaint-confirmation',
                ['complaint' => $complaint],
                function ($message) use ($complaint) {
                    $message->to($complaint->email)
                        ->subject('የቅሬታ ማረጋገጫ - ቲኬት ቁጥር: ' . $complaint->ticket_number);
                }
            );

            Log::info('Confirmation email sent to: ' . $complaint->email);
        } catch (\Throwable $e) {
            Log::error('Complaint confirmation email sending failed: ' . $e->getMessage());
        }
    }
}
