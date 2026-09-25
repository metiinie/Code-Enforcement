<?php

namespace App\Services\Sms;

use App\Models\Complaint;
use App\Models\SmsMessage;
use App\Models\Tip;
use App\Models\User;

class CitizenNotifier
{
    public function __construct(protected SmsManager $sms)
    {
    }

    public function complaintStatusUpdated(Complaint $complaint, string $newStatus): ?SmsMessage
    {
        if (empty($complaint->phone)) {
            return null;
        }

        $statusLabels = [
            'pending'     => 'በመጠባበቅ ላይ',
            'assigned'    => 'ለባለሙያ ተመድቧል',
            'in_progress' => 'በምርመራ ሂደት ላይ',
            'resolved'    => 'እልባት አግኝቷል',
            'closed'      => 'ተዘግቷል',
            'escalated'   => 'ወደ ከፍተኛ አካል ተላልፏል',
        ];

        $amharicStatus = $statusLabels[$newStatus] ?? $newStatus;
        $message = "የቅሬታ ቁጥር: {$complaint->ticket_number}። ሁኔታው ወደ '{$amharicStatus}' ተቀይሯል። አዲስ አበባ ደንብ ማስከበር ባለስልጣን።";

        return $this->sms->send($complaint->phone, $message, [
            'template_key'    => 'complaint_status_updated',
            'notifiable_type' => Complaint::class,
            'notifiable_id'   => $complaint->id,
            'meta'            => ['status' => $newStatus],
        ]);
    }

    public function complaintAssigned(Complaint $complaint, int $assignedToUserId): ?SmsMessage
    {
        if (empty($complaint->phone)) {
            return null;
        }

        $officer = User::find($assignedToUserId);
        $officerName = $officer?->name ?? 'የደንብ ባለሙያ';
        $message = "የቅሬታ ቁጥር: {$complaint->ticket_number}። አቤቱታዎ ለባለሙያ {$officerName} ተመድቦ በምርመራ ላይ ይገኛል። አዲስ አበባ ደንብ ማስከበር ባለስልጣን።";

        return $this->sms->send($complaint->phone, $message, [
            'template_key'    => 'complaint_assigned',
            'notifiable_type' => Complaint::class,
            'notifiable_id'   => $complaint->id,
            'meta'            => ['assigned_to' => $assignedToUserId],
        ]);
    }

    public function complaintSurvey(Complaint $complaint, string $surveyUrl, ?string $phone = null, ?string $customMessage = null): ?SmsMessage
    {
        $targetPhone = $phone ?: $complaint->phone;
        if (empty($targetPhone)) {
            return null;
        }

        $message = $customMessage 
            ?: "የቅሬታ ቁጥር: {$complaint->ticket_number} እልባት አግኝቷል። እባክዎ የአገልግሎት እርካታዎትን በዚህ ሊንክ ይገምግሙ፡ {$surveyUrl}። አዲስ አበባ ደንብ ማስከበር።";

        return $this->sms->send($targetPhone, $message, [
            'template_key'    => 'complaint_survey',
            'notifiable_type' => Complaint::class,
            'notifiable_id'   => $complaint->id,
            'meta'            => ['survey_url' => $surveyUrl],
        ]);
    }

    public function tipStatusUpdated(Tip $tip, string $newStatus): ?SmsMessage
    {
        $phone = $tip->caller_phone ?? $tip->reporter_phone;
        if (empty($phone)) {
            return null;
        }

        $statusLabels = [
            'pending'             => 'በመጠባበቅ ላይ',
            'under_review'        => 'በግምገማ ላይ',
            'investigating'       => 'በምርመራ ላይ',
            'under_investigation' => 'በምርመራ ላይ',
            'verified'            => 'የተረጋገጠ',
            'dispatched'          => 'ለስምሪት የተላከ',
            'action_taken'        => 'እርምጃ ተወስዷል',
            'closed'              => 'የተዘጋ',
            'false_report'        => 'ሀሰተኛ ጥቆማ',
        ];

        $amharicStatus = $statusLabels[$newStatus] ?? $newStatus;
        $message = "የጥቆማ መለያ: {$tip->tip_number}። የጥቆማው ሁኔታ: '{$amharicStatus}'። አዲስ አበባ ደንብ ማስከበር ባለስልጣን።";

        return $this->sms->send($phone, $message, [
            'template_key'    => 'tip_status_updated',
            'notifiable_type' => Tip::class,
            'notifiable_id'   => $tip->id,
            'meta'            => ['status' => $newStatus],
        ]);
    }
}
