<?php

namespace App\Models\Mpp;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BaselinePosition extends Model
{
    protected $table = 'mpp_baseline_positions';

    protected $fillable = [
        'batch_id',
        'position_key',
        'position_type',
        'hod_name',
        'job_code',
        'employment_type',
        'cost_center',
        'pnl_mapping',
        'employee_name',
        'employee_id',
        'join_date',
        'division',
        'department',
        'brand',
        'job_grade',
        'reporting_manager',
        'remarks',
        'store_code',
        'store_status',
        'mall',
        'employee_status',
        'job_title',
        'is_vacant',
        'january',
        'february',
        'march',
        'april',
        'may',
        'june',
        'july',
        'august',
        'september',
        'october',
        'november',
        'december',
        'import_id',
        'source_row',
    ];

    protected $casts = [
        'join_date' => 'date',
        'is_vacant' => 'boolean',
        'january' => 'boolean',
        'february' => 'boolean',
        'march' => 'boolean',
        'april' => 'boolean',
        'may' => 'boolean',
        'june' => 'boolean',
        'july' => 'boolean',
        'august' => 'boolean',
        'september' => 'boolean',
        'october' => 'boolean',
        'november' => 'boolean',
        'december' => 'boolean',
    ];

    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('MPP baseline snapshots are immutable.'));
        static::deleting(fn () => throw new \LogicException('MPP baseline snapshots are immutable.'));
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class, 'batch_id');
    }
    public function sourceImport(): BelongsTo
    {
        return $this->belongsTo(MppImport::class, 'import_id');
    }

}
