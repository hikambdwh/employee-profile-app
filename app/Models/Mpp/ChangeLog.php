<?php

namespace App\Models\Mpp;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChangeLog extends Model
{
    protected $table = 'mpp_change_logs';

    protected $fillable = [
        'batch_id',
        'position_key',
        'action',
        'old_values',
        'new_values',
        'reason',
        'performed_by',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    public const UPDATED_AT = null;

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class, 'batch_id');
    }
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

}
