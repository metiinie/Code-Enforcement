<?php

namespace App\Domain\Awareness\DTOs;

class EngagementData
{
    /**
     * @param array<array{name_am: string, gender: string, age?: int|null}> $attendees
     */
    public function __construct(
        public readonly int $campaignId,
        public readonly string $engagementType,
        public readonly int $subCityId,
        public readonly int $woredaId,
        public readonly string $violationType,
        public readonly string $sessionDatetime,
        public readonly int $createdBy,
        public readonly ?string $localUuid = null,
        public readonly ?string $blockNumber = null,
        public readonly ?string $citizenName = null,
        public readonly ?string $citizenGender = null,
        public readonly ?int $citizenAge = null,
        public readonly ?int $headcount = null,
        public readonly ?string $stakeholderPartner = null,
        public readonly ?string $organizationType = null,
        public readonly ?int $orgHeadcountMale = null,
        public readonly ?int $orgHeadcountFemale = null,
        public readonly int $roundNumber = 1,
        public readonly ?string $violationPhotoBase64 = null,
        public readonly ?string $officerSignature = null,
        public readonly array $attendees = [],
        public readonly string $status = 'draft',
    ) {}

    public static function fromSyncPayload(array $raw, int $userId): self
    {
        return new self(
            campaignId: (int) $raw['campaign_id'],
            engagementType: $raw['engagement_type'],
            subCityId: (int) $raw['sub_city_id'],
            woredaId: (int) $raw['woreda_id'],
            violationType: $raw['violation_type'],
            sessionDatetime: $raw['session_datetime'],
            createdBy: $userId,
            localUuid: $raw['local_uuid'] ?? null,
            blockNumber: $raw['block_number'] ?? null,
            citizenName: $raw['citizen_name'] ?? null,
            citizenGender: $raw['citizen_gender'] ?? null,
            citizenAge: isset($raw['citizen_age']) ? (int) $raw['citizen_age'] : null,
            headcount: isset($raw['headcount']) ? (int) $raw['headcount'] : null,
            stakeholderPartner: $raw['stakeholder_partner'] ?? null,
            organizationType: $raw['organization_type'] ?? null,
            orgHeadcountMale: isset($raw['org_headcount_male']) ? (int) $raw['org_headcount_male'] : null,
            orgHeadcountFemale: isset($raw['org_headcount_female']) ? (int) $raw['org_headcount_female'] : null,
            roundNumber: isset($raw['round_number']) ? (int) $raw['round_number'] : 1,
            violationPhotoBase64: $raw['violation_photo_path'] ?? null,
            officerSignature: $raw['officer_signature'] ?? null,
            attendees: $raw['attendees'] ?? [],
            status: $raw['status'] ?? 'draft',
        );
    }
}
