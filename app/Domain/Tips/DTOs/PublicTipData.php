<?php

namespace App\Domain\Tips\DTOs;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

class PublicTipData
{
    /**
     * @param array<UploadedFile> $evidenceFiles
     */
    public function __construct(
        public readonly string $tipType,
        public readonly string $location,
        public readonly string $description,
        public readonly string $urgencyLevel = 'medium',
        public readonly ?string $reporterName = null,
        public readonly ?string $reporterEmail = null,
        public readonly ?string $reporterPhone = null,
        public readonly bool $isAnonymous = false,
        public readonly ?string $tipTypeOther = null,
        public readonly ?string $subCity = null,
        public readonly ?string $woreda = null,
        public readonly ?string $specificAddress = null,
        public readonly ?string $suspectName = null,
        public readonly ?string $suspectDescription = null,
        public readonly ?string $suspectVehicle = null,
        public readonly ?string $suspectCompany = null,
        public readonly ?string $evidenceDescription = null,
        public readonly bool $isOngoing = false,
        public readonly array $evidenceFiles = [],
    ) {}

    public static function fromRequest(Request $request): self
    {
        $validated = $request->validate([
            'reporter_name' => 'nullable|string|max:255',
            'reporter_email' => 'nullable|email|max:255',
            'reporter_phone' => 'nullable|string|max:20',
            'is_anonymous' => 'sometimes|boolean',
            'tip_type' => 'required|string|in:illegal_trade,alcohol_sales,land_grabbing,drug_activity,counterfeit_goods,illegal_construction,environmental_violation,other',
            'tip_type_other' => 'required_if:tip_type,other|nullable|string|max:255',
            'location' => 'required|string|max:255',
            'sub_city' => 'nullable|string|max:100',
            'woreda' => 'nullable|string|max:100',
            'specific_address' => 'nullable|string|max:255',
            'description' => 'required|string|max:5000',
            'suspect_name' => 'nullable|string|max:255',
            'suspect_description' => 'nullable|string|max:1000',
            'suspect_vehicle' => 'nullable|string|max:255',
            'suspect_company' => 'nullable|string|max:255',
            'has_evidence' => 'sometimes|boolean',
            'evidence_description' => 'nullable|string|max:1000',
            'evidence_files.*' => 'nullable|file|max:20480|mimes:jpg,jpeg,png,mp4,mov,pdf,doc,docx,xls,xlsx,txt',
            'urgency_level' => 'required|string|in:low,medium,high,immediate',
            'is_ongoing' => 'sometimes|boolean',
        ]);

        $isAnonymous = $request->has('is_anonymous') && (bool) $request->input('is_anonymous');

        return new self(
            tipType: $validated['tip_type'],
            location: $validated['location'],
            description: $validated['description'],
            urgencyLevel: $validated['urgency_level'] ?? 'medium',
            reporterName: $isAnonymous ? null : ($validated['reporter_name'] ?? null),
            reporterEmail: $isAnonymous ? null : ($validated['reporter_email'] ?? null),
            reporterPhone: $isAnonymous ? null : ($validated['reporter_phone'] ?? null),
            isAnonymous: $isAnonymous,
            tipTypeOther: $validated['tip_type_other'] ?? null,
            subCity: $validated['sub_city'] ?? null,
            woreda: $validated['woreda'] ?? null,
            specificAddress: $validated['specific_address'] ?? null,
            suspectName: $validated['suspect_name'] ?? null,
            suspectDescription: $validated['suspect_description'] ?? null,
            suspectVehicle: $validated['suspect_vehicle'] ?? null,
            suspectCompany: $validated['suspect_company'] ?? null,
            evidenceDescription: $validated['evidence_description'] ?? null,
            isOngoing: $request->has('is_ongoing') && (bool) $request->input('is_ongoing'),
            evidenceFiles: $request->file('evidence_files') ?? [],
        );
    }
}
