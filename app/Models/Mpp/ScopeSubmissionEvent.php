<?php

namespace App\Models\Mpp;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScopeSubmissionEvent extends Model
{
    protected $table = 'mpp_scope_submission_events';

    public const UPDATED_AT = null;
    public const SUBMITTED = 'SUBMITTED';
    public const REOPENED = 'REOPENED';

    protected $fillable = [
        'batch_id', 'scope_type', 'scope_name', 'action', 'performed_by',
        'reason', 'position_count', 'december_headcount',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Submission activity is append-only.'));
        static::deleting(fn () => throw new \LogicException('Submission activity is append-only.'));
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
