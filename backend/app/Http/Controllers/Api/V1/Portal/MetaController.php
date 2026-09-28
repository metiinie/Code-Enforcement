<?php

namespace App\Http\Controllers\Api\V1\Portal;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Models\SubCity;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class MetaController extends Controller
{
    public function index(): JsonResponse
    {
        $data = Cache::remember('portal_metadata', 3600, function () {
            $subCities = SubCity::with(['woredas:id,name_am,name_en,sub_city_id'])
                ->orderBy('name_am')
                ->get(['id', 'name_am', 'name_en']);

            $complaintTypes = [
                ['key' => 'illegal_trade', 'label_am' => 'ያልተፈቀደ ንግድ', 'label_en' => 'Illegal Trade'],
                ['key' => 'corruption', 'label_am' => 'ሙስና እና ብልሹ አሰራር', 'label_en' => 'Corruption'],
                ['key' => 'misconduct', 'label_am' => 'የስነ-ምግባር ጉድለት', 'label_en' => 'Officer Misconduct'],
                ['key' => 'property_dispute', 'label_am' => 'የይዞታ ክርክር', 'label_en' => 'Property Dispute'],
                ['key' => 'harassment', 'label_am' => 'ትንኮሳ', 'label_en' => 'Harassment'],
                ['key' => 'fraud', 'label_am' => 'ማታለል / ማጭበርበር', 'label_en' => 'Fraud'],
                ['key' => 'environmental', 'label_am' => 'አካባቢያዊ ደንብ መተላለፍ', 'label_en' => 'Environmental Violation'],
                ['key' => 'other', 'label_am' => 'ሌላ', 'label_en' => 'Other'],
            ];

            $tipTypes = [
                ['key' => 'illegal_trade', 'label_am' => 'ያልተፈቀደ ንግድ', 'label_en' => 'Illegal Trade'],
                ['key' => 'alcohol_sales', 'label_am' => 'ህገወጥ የአልኮል ሽያጭ', 'label_en' => 'Illegal Alcohol Sales'],
                ['key' => 'land_grabbing', 'label_am' => 'የመሬት ወረራ', 'label_en' => 'Land Grabbing'],
                ['key' => 'drug_activity', 'label_am' => 'አደንዛዥ እጽ ዝውውር', 'label_en' => 'Drug Activity'],
                ['key' => 'counterfeit_goods', 'label_am' => 'የተጭበረበሩ ምርቶች', 'label_en' => 'Counterfeit Goods'],
                ['key' => 'illegal_construction', 'label_am' => 'ህገወጥ ግንባታ', 'label_en' => 'Illegal Construction'],
                ['key' => 'environmental_violation', 'label_am' => 'የአካባቢ ብክለት', 'label_en' => 'Environmental Violation'],
                ['key' => 'other', 'label_am' => 'ሌላ', 'label_en' => 'Other'],
            ];

            $portalSettings = [
                'site_title' => SiteSetting::get('site_title', 'Addis Ababa Law Enforcement Portal'),
                'emergency_phone' => SiteSetting::get('emergency_phone', '991'),
                'support_email' => SiteSetting::get('support_email', 'contact@aalea.gov.et'),
                'primary_color' => SiteSetting::get('primary_color', '#1e3a5f'),
                'accent_color' => SiteSetting::get('accent_color', '#e8b84b'),
            ];

            return [
                'sub_cities' => $subCities,
                'complaint_types' => $complaintTypes,
                'tip_types' => $tipTypes,
                'settings' => $portalSettings,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }
}
