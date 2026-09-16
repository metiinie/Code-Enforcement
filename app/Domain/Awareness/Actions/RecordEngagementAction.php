<?php

namespace App\Domain\Awareness\Actions;

use App\Domain\Awareness\DTOs\EngagementData;
use App\Models\AwarenessEngagement;
use App\Models\EngagementAttendee;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class RecordEngagementAction
{
    public function execute(EngagementData $data): AwarenessEngagement
    {
        return DB::transaction(function () use ($data) {
            $photoPath = null;

            if (!empty($data->violationPhotoBase64) && str_starts_with($data->violationPhotoBase64, 'data:image')) {
                $rawImage = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $data->violationPhotoBase64));
                $identifier = $data->localUuid ?? uniqid();
                $photoPath = 'engagements/photo_' . $identifier . '.jpg';
                Storage::disk('public')->put($photoPath, $rawImage);
            }

            $engagement = AwarenessEngagement::create([
                'local_uuid'           => $data->localUuid,
                'campaign_id'          => $data->campaignId,
                'engagement_type'      => $data->engagementType,
                'sub_city_id'          => $data->subCityId,
                'woreda_id'            => $data->woredaId,
                'block_number'         => $data->blockNumber,
                'violation_type'       => $data->violationType,
                'citizen_name'         => $data->citizenName,
                'citizen_gender'       => $data->citizenGender,
                'citizen_age'          => $data->citizenAge,
                'headcount'            => $data->headcount,
                'stakeholder_partner'  => $data->stakeholderPartner,
                'organization_type'    => $data->organizationType,
                'org_headcount_male'   => $data->orgHeadcountMale,
                'org_headcount_female' => $data->orgHeadcountFemale,
                'session_datetime'     => $data->sessionDatetime,
                'round_number'         => $data->roundNumber,
                'created_by'           => $data->createdBy,
                'status'               => $data->status,
                'violation_photo_path' => $photoPath,
                'officer_signature'    => $data->officerSignature,
            ]);

            if (!empty($data->attendees)) {
                foreach ($data->attendees as $attendee) {
                    EngagementAttendee::create([
                        'engagement_id' => $engagement->id,
                        'name_am'       => $attendee['name_am'] ?? '',
                        'gender'        => $attendee['gender'] ?? 'male',
                        'age'           => $attendee['age'] ?? null,
                    ]);
                }
            }

            return $engagement;
        });
    }
}
