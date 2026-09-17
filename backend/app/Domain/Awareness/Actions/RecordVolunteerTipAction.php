<?php

namespace App\Domain\Awareness\Actions;

use App\Models\VolunteerTip;
use Illuminate\Support\Facades\Storage;

class RecordVolunteerTipAction
{
    public function execute(array $raw, int $receivedByUserId): VolunteerTip
    {
        $evidencePath = null;
        if (!empty($raw['evidence_photo']) && str_starts_with($raw['evidence_photo'], 'data:image')) {
            $pData = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $raw['evidence_photo']));
            $identifier = $raw['local_uuid'] ?? uniqid();
            $evidencePath = 'tips/evidence_' . $identifier . '.jpg';
            Storage::disk('public')->put($evidencePath, $pData);
        }

        $sigPath = null;
        if (!empty($raw['volunteer_signature_path']) && str_starts_with($raw['volunteer_signature_path'], 'data:image')) {
            $sData = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $raw['volunteer_signature_path']));
            $identifier = $raw['local_uuid'] ?? uniqid();
            $sigPath = 'tips/sig_' . $identifier . '.png';
            Storage::disk('public')->put($sigPath, $sData);
        }

        return VolunteerTip::create([
            'tip_code'                 => 'TIP-' . date('Ymd') . '-' . str_pad(random_int(0, 9999), 4, '0', STR_PAD_LEFT),
            'local_uuid'               => $raw['local_uuid'] ?? null,
            'suspect_name'             => $raw['suspect_name'] ?? null,
            'violation_type'           => $raw['violation_type'],
            'violation_location'       => $raw['violation_location'],
            'sub_city_id'              => $raw['sub_city_id'],
            'woreda_id'                => $raw['woreda_id'],
            'block_number'             => $raw['block_number'] ?? null,
            'violation_date'           => $raw['violation_date'],
            'reported_date'            => $raw['reported_date'],
            'urgency_level'            => $raw['urgency_level'] ?? 'medium',
            'volunteer_name'           => $raw['volunteer_name'] ?? null,
            'is_anonymous'             => (bool) ($raw['is_anonymous'] ?? false),
            'volunteer_signature_path' => $sigPath,
            'evidence_photo'           => $evidencePath,
            'received_by'              => $receivedByUserId,
            'status'                   => 'pending',
        ]);
    }
}
