<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

use Spatie\Permission\Traits\HasRoles;
use Laravel\Sanctum\HasApiTokens;
use Filament\Panel;
use Filament\Models\Contracts\FilamentUser;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles, HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'username',
        'password',
        'sub_city',
        'woreda',
        'woreda_id',
        'sub_city_id',
    ];

    protected static function boot()
    {
        parent::boot();

        static::saving(function (User $user) {
            if ($user->sub_city_id && blank($user->sub_city)) {
                $user->sub_city = SubCity::find($user->sub_city_id)?->name_en;
            }
            if ($user->woreda_id && blank($user->woreda)) {
                $user->woreda = Woreda::find($user->woreda_id)?->name_en;
            }
        });
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function woreda()
    {
        return $this->belongsTo(Woreda::class);
    }

    public function woredaRecord()
    {
        return $this->belongsTo(Woreda::class, 'woreda_id');
    }

    public function subCity()
    {
        return $this->belongsTo(SubCity::class);
    }

    public function officer()
    {
        return $this->hasOne(Officer::class);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        // For this HR system, all authenticated users with roles can access the panel.
        return true;
    }
}
