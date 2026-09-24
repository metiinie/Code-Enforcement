<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Officer extends Model
{
    use HasFactory;

    protected $fillable = [
        'badge_number',
        'user_id',
        'department_id',
        'rank',
        'rank_am',
        'specialization',
        'phone',
        'status',
        'date_joined',
        'notes',
        'is_available',
        'case_load_limit',
    ];

    protected $casts = [
        'date_joined' => 'date',
        'is_available' => 'boolean',
    ];

    public static function getOrCreateForUser(User|int $user): self
    {
        $userId = $user instanceof User ? $user->id : (int) $user;
        $existing = static::where('user_id', $userId)->first();
        if ($existing) {
            return $existing;
        }

        $userModel = $user instanceof User ? $user : User::with('roles')->find($userId);
        if (! $userModel) {
            throw new \InvalidArgumentException("User ID {$userId} not found for officer profile provisioning.");
        }

        $deptId = Department::value('id') ?? 1;
        $roleName = $userModel->roles->first()?->name ?? 'officer';

        $rank = match ($roleName) {
            'super_admin'         => 'Chief Inspector / Director',
            'admin'               => 'Administrative Inspector',
            'call_center_manager' => 'Internal Affairs Investigator',
            'supervisor'          => 'Supervisor',
            'enforcement_officer' => 'Senior Enforcement Officer',
            default               => 'Patrol Officer',
        };

        $badgePrefix = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $userModel->username ?? $userModel->name ?? 'OFFICER'), 0, 10));
        $badgeNumber = 'BADGE-' . $badgePrefix;

        if (static::where('badge_number', $badgeNumber)->exists()) {
            $badgeNumber .= '-' . $userModel->id;
        }

        return static::create([
            'user_id'         => $userModel->id,
            'department_id'   => $deptId,
            'badge_number'    => $badgeNumber,
            'rank'            => $rank,
            'status'          => 'active',
            'is_available'    => true,
            'case_load_limit' => 25,
        ]);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function assignments()
    {
        return $this->hasMany(CaseAssignment::class);
    }

    public function getFullNameAttribute(): string
    {
        return $this->user?->name ?? 'Unknown Officer';
    }
}
