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
            'subject' => $data->subject,
            'description' => $data->description,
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
