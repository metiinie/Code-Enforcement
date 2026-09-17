<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FieldAttachment extends Model
{
    protected $fillable = [
        'local_uuid',
        'entity_type',
        'entity_uuid',
        'file_path',
        'file_name',
        'mime_type',
        'file_size',
        'uploaded_by',
        'caption',
    ];

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getUrlAttribute(): string
    {
        return asset('storage/' . $this->file_path);
    }
}
