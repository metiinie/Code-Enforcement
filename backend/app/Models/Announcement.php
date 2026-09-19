<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    protected $guarded = [];

    protected $casts = [
        'publish_date' => 'datetime',
        'is_urgent' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected $appends = [
        'title',
        'body',
    ];

    public function getTitleAttribute(): string
    {
        return $this->title_am ?? $this->title_en ?? '';
    }

    public function getBodyAttribute(): string
    {
        return $this->content_am ?? $this->content_en ?? '';
    }
}

