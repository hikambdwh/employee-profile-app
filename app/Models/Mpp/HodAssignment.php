<?php

namespace App\Models\Mpp;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HodAssignment extends Model
{
    protected $table = 'mpp_hod_assignments';

    protected $fillable = [
        'batch_id',
        'user_id',
        'division',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class, 'batch_id');
    }
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
    public function positions(): HasMany
    {
        return $this->hasMany(Position::class, 'hod_assignment_id');
    }

}
