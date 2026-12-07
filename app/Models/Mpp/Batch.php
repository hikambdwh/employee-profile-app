<?php

namespace App\Models\Mpp;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Batch extends Model
{
    protected $table = 'mpp_batches';

    protected $fillable = [
        'name',
        'year',
        'status',
        'description',
        'start_date',
        'due_date',
        'created_by',
        'published_at',
        'closed_at',
    ];

    protected $casts = [
        'year' => 'integer',
        'start_date' => 'date',
        'due_date' => 'date',
        'published_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public const DRAFT = 'DRAFT';
    public const HROD_PREPARATION = 'HROD_PREPARATION';
    public const HOD_UPDATE = 'HOD_UPDATE';

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
    public function positions(): HasMany
    {
        return $this->hasMany(Position::class, 'batch_id');
    }
    public function baselinePositions(): HasMany
    {
        return $this->hasMany(BaselinePosition::class, 'batch_id');
    }
    public function imports(): HasMany
    {
        return $this->hasMany(MppImport::class, 'batch_id');
    }
    public function assignments(): HasMany
    {
        return $this->hasMany(HodAssignment::class, 'batch_id');
    }
    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class, 'batch_id');
    }
    public function changeLogs(): HasMany
    {
        return $this->hasMany(ChangeLog::class, 'batch_id');
    }

}
