<?php

namespace App\Models\Mpp;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Submission extends Model
{
    protected $table = 'mpp_submissions';

    protected $fillable = [
        'batch_id',
        'user_id',
        'status',
        'submitted_at',
        'reopened_at',
        'reopened_by',
        'remarks',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'reopened_at' => 'datetime',
    ];

    public const PENDING = 'PENDING';
    public const IN_PROGRESS = 'IN_PROGRESS';
    public const SUBMITTED = 'SUBMITTED';

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class, 'batch_id');
    }
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
    public function reopenedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reopened_by');
    }

}
