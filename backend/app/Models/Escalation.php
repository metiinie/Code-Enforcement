<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Escalation extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    public const TYPE_ADMINISTRATIVE = 'administrative_review';
    public const TYPE_COURT = 'court_action';
    public const TYPE_TASK_FORCE = 'task_force';

    protected static function booted(): void
    {
        static::creating(function (self $escalation) {
            // Keep polymorphic fields and legacy complaint_id synchronized
            if (empty($escalation->escalatable_type) && !empty($escalation->complaint_id)) {
                $escalation->escalatable_type = Complaint::class;
                $escalation->escalatable_id = $escalation->complaint_id;
            } elseif ($escalation->escalatable_type === Complaint::class && empty($escalation->complaint_id)) {
                $escalation->complaint_id = $escalation->escalatable_id;
            }
        });

        static::created(function (self $escalation) {
            if ($escalation->escalated_to) {
                $target = User::find($escalation->escalated_to);
                $target?->notify(new \App\Notifications\CaseEscalatedNotification($escalation));
            }

            // If a Violation Record is escalated to court or joint task force, advance its lifecycle status
            if ($escalation->escalatable_type === ViolationRecord::class || $escalation->escalatable_type === 'App\\Models\\ViolationRecord') {
                $violation = $escalation->escalatable ?? ViolationRecord::find($escalation->escalatable_id);
                if ($violation && in_array($escalation->escalation_type, [self::TYPE_COURT, self::TYPE_TASK_FORCE], true)) {
                    $violation->update(['status' => 'court_filed']);
                }
            }
        });
    }

    protected $fillable = [
        'complaint_id',
        'escalatable_type',
        'escalatable_id',
        'escalation_type',
        'court_case_number',
        'hearing_date',
        'escalated_by',
        'escalated_to',
        'level',
        'reason',
        'notes',
        'resolved_at',
        'status',
    ];

    protected $casts = [
        'resolved_at'  => 'datetime',
        'hearing_date' => 'date',
        'level'        => 'integer',
    ];

    public function escalatable(): MorphTo
    {
        return $this->morphTo();
    }

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }

    public function violationRecord(): BelongsTo
    {
        return $this->belongsTo(ViolationRecord::class, 'escalatable_id')
            ->where('escalatable_type', ViolationRecord::class);
    }

    public function escalatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'escalated_by');
    }

    public function escalatedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'escalated_to');
    }
}
