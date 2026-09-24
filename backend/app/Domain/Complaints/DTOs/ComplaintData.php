<?php

namespace App\Domain\Complaints\DTOs;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

class ComplaintData
{
    /**
     * @param array<UploadedFile> $attachmentFiles
     */
    public function __construct(
        public readonly string $fullName,
        public readonly string $email,
        public readonly string $phone,
        public readonly string $complaintType,
        public readonly string $incidentDate,
        public readonly string $incidentLocation,
        public readonly string $subject,
        public readonly string $description,
        public readonly string $priority = 'medium',
        public readonly ?int $subCityId = null,
        public readonly ?int $woredaId = null,
        public readonly ?string $idNumber = null,
        public readonly ?string $address = null,
        public readonly ?string $complaintTypeOther = null,
        public readonly ?string $officerName = null,
        public readonly ?string $officerBadge = null,
        public readonly ?string $evidenceDescription = null,
        public readonly ?string $confiscatedItems = null,
        public readonly ?float $confiscatedValue = null,
        public readonly ?string $confiscationReason = null,
        public readonly ?string $confiscationLocation = null,
        public readonly bool $isAnonymous = false,
        public readonly array $attachmentFiles = [],
    ) {}

    public static function fromRequest(Request $request): self
    {
        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            'sub_city_id' => 'nullable|integer|exists:sub_cities,id',
            'woreda_id' => 'nullable|integer|exists:woredas,id',
            'id_number' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'complaint_type' => 'required|string|in:illegal_trade,corruption,misconduct,property_dispute,harassment,fraud,environmental,other,goods_confiscation,officer_misconduct,service_delivery,uniform_issue,salary_issue',
            'complaint_type_other' => 'required_if:complaint_type,other|nullable|string|max:255',
            'incident_date' => 'required|date|before_or_equal:today',
            'incident_location' => 'required|string|max:255',
            'officer_name' => 'nullable|string|max:255',
            'officer_badge' => 'nullable|string|max:50',
            'subject' => 'required|string|max:255',
            'description' => 'required|string|max:5000',
            'evidence_description' => 'nullable|string|max:1000',
            'priority' => 'required|string|in:low,medium,high,critical,urgent',
            'attachments.*' => 'nullable|file|max:10240|mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx,txt',
            'confiscated_items' => 'nullable|string|max:500',
            'confiscated_value' => 'nullable|numeric|min:0',
            'confiscation_reason' => 'nullable|string|max:255',
            'confiscation_location' => 'nullable|string|max:255',
            'is_anonymous' => 'sometimes|boolean',
        ]);

        $subCityId = isset($validated['sub_city_id']) && $validated['sub_city_id'] ? (int) $validated['sub_city_id'] : null;
        if (! $subCityId) {
            $subCityInput = $request->input('sub_city') ?? $request->input('incident_location');
            if ($subCityInput) {
                $found = \App\Models\SubCity::where('name_am', $subCityInput)
                    ->orWhere('name_en', $subCityInput)
                    ->orWhereRaw('LOWER(name_en) = ?', [strtolower($subCityInput)])
                    ->first();
                if ($found) {
                    $subCityId = $found->id;
                }
            }
        }

        $woredaId = isset($validated['woreda_id']) && $validated['woreda_id'] ? (int) $validated['woreda_id'] : null;
        if (! $woredaId) {
            $woredaInput = $request->input('incident_woreda') ?? $request->input('woreda');
            if ($woredaInput) {
                $wQuery = \App\Models\Woreda::query();
                if ($subCityId) {
                    $wQuery->where('sub_city_id', $subCityId);
                }
                $foundW = $wQuery->where(function ($wq) use ($woredaInput) {
                    $wq->where('name_am', $woredaInput)
                       ->orWhere('name_en', $woredaInput);
                })->first();
                if ($foundW) {
                    $woredaId = $foundW->id;
                }
            }
        }

        return new self(
            fullName: $validated['full_name'],
            email: $validated['email'],
            phone: $validated['phone'],
            complaintType: $validated['complaint_type'],
            incidentDate: $validated['incident_date'],
            incidentLocation: $validated['incident_location'],
            subject: $validated['subject'],
            description: $validated['description'],
            priority: $validated['priority'] ?? 'medium',
            subCityId: $subCityId,
            woredaId: $woredaId,
            idNumber: $validated['id_number'] ?? null,
            address: $validated['address'] ?? null,
            complaintTypeOther: $validated['complaint_type_other'] ?? null,
            officerName: $validated['officer_name'] ?? null,
            officerBadge: $validated['officer_badge'] ?? null,
            evidenceDescription: $validated['evidence_description'] ?? null,
            confiscatedItems: $validated['confiscated_items'] ?? null,
            confiscatedValue: isset($validated['confiscated_value']) ? (float) $validated['confiscated_value'] : null,
            confiscationReason: $validated['confiscation_reason'] ?? null,
            confiscationLocation: $validated['confiscation_location'] ?? null,
            isAnonymous: $request->has('is_anonymous') && (bool) $request->input('is_anonymous'),
            attachmentFiles: $request->file('attachments') ?? [],
        );
    }

    public static function fromArray(array $data, array $attachmentFiles = []): self
    {
        return new self(
            fullName: $data['full_name'],
            email: $data['email'],
            phone: $data['phone'],
            complaintType: $data['complaint_type'],
            incidentDate: $data['incident_date'],
            incidentLocation: $data['incident_location'],
            subject: $data['subject'],
            description: $data['description'],
            priority: $data['priority'] ?? 'medium',
            subCityId: isset($data['sub_city_id']) && $data['sub_city_id'] ? (int) $data['sub_city_id'] : null,
            woredaId: isset($data['woreda_id']) && $data['woreda_id'] ? (int) $data['woreda_id'] : null,
            idNumber: $data['id_number'] ?? null,
            address: $data['address'] ?? null,
            complaintTypeOther: $data['complaint_type_other'] ?? null,
            officerName: $data['officer_name'] ?? null,
            officerBadge: $data['officer_badge'] ?? null,
            evidenceDescription: $data['evidence_description'] ?? null,
            confiscatedItems: $data['confiscated_items'] ?? null,
            confiscatedValue: isset($data['confiscated_value']) ? (float) $data['confiscated_value'] : null,
            confiscationReason: $data['confiscation_reason'] ?? null,
            confiscationLocation: $data['confiscation_location'] ?? null,
            isAnonymous: (bool) ($data['is_anonymous'] ?? false),
            attachmentFiles: $attachmentFiles,
        );
    }
}
