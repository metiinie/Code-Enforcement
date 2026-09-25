<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AwarenessEngagement extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'engagement_code', 'local_uuid', 'local_updated_at', 'server_version', 'campaign_id', 'engagement_type', 'sub_city_id', 'woreda_id', 'block_number',
        'violation_type', 'round_number', 'citizen_name', 'citizen_gender', 'citizen_age',
        'headcount', 'stakeholder_partner', 'organization_type', 'org_headcount_male',
        'org_headcount_female', 'session_datetime', 'created_by', 'status', 'approved_by',
        'approved_at', 'rejection_note',
        // Media & Additional info
        'violation_photo_path', 'officer_signature', 'final_description',
    ];

    protected $casts = [
        'session_datetime'     => 'datetime',
        'approved_at'          => 'timestamp',
        'violation_photo_path' => 'array',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(fn($m) => $m->engagement_code = 'ENG-' . date('Ymd') . '-' . str_pad(random_int(0, 9999), 4, '0', STR_PAD_LEFT));
    }

    public function campaign()
    {
        return $this->belongsTo(Campaign::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function attendees()
    {
        return $this->hasMany(EngagementAttendee::class, 'engagement_id');
    }

    public function volunteerTips()
    {
        return $this->hasMany(VolunteerTip::class, 'engagement_id');
    }



    public function subCity()
    {
        return $this->belongsTo(SubCity::class);
    }

    public function woreda()
    {
        return $this->belongsTo(Woreda::class);
    }

    // Block-level scope — Field roles see their own records, coordinators/admins see their jurisdiction + created
    public function scopeForUser($q, User $user)
    {
        if ($user->hasRole('super_admin')) {
            return $q;
        }

        if ($user->hasRole('admin')) {
            return $q->where(function ($sub) use ($user) {
                $sub->where('created_by', $user->id);
                if ($user->sub_city_id) {
                    $sub->orWhere('sub_city_id', $user->sub_city_id);
                }
            });
        }

        if ($user->hasRole('woreda_coordinator')) {
            return $q->where(function ($sub) use ($user) {
                $sub->where('created_by', $user->id);
                if ($user->woreda_id) {
                    $sub->orWhere('woreda_id', $user->woreda_id);
                }
            });
        }

        if ($user->hasAnyRole(['field_officer', 'enforcement_officer', 'paramilitary', 'field'])) {
            return $q->where('created_by', $user->id);
        }

        return $q->where('created_by', $user->id);
    }

    public function scopePendingApproval($q)
    {
        return $q->where('status', 'submitted');
    }

    public static function violationLabels(): array
    {
        return [
            'illegal_land_invasion'  => __('Illegal Land Invasion'),
            'illegal_construction'   => __('Illegal Construction'),
            'illegal_expansion'      => __('Illegal Expansion'),
            'illegal_waste_disposal' => __('Illegal Waste Disposal'),
            'road_safety'            => __('Road Safety'),
            'illegal_trade'          => __('Illegal Trade'),
            'illegal_animal_trade'   => __('Illegal Animal Trade'),
            'disturbing_acts'        => __('Disturbing Acts'),
            'illegal_advertisement'  => __('Illegal Advertisement'),
        ];
    }
}
