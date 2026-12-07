<?php

namespace App\Models\Mpp;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Position extends Model
{
    protected $table = 'mpp_positions';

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
        'baseline_position_id',
        'hod_assignment_id',
        'created_by',
        'updated_by',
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

    public const MONTHS = ['january', 'february', 'march', 'april', 'may', 'june', 'july', 'august', 'september', 'october', 'november', 'december'];

    // Scope data only; write operations must also check role, workflow and submission.
    public function scopeForHod(Builder $query, int $userId, int $batchId): Builder
    {
        return $query->where('batch_id', $batchId)
            ->whereExists(function ($assignment) use ($userId, $batchId) {
                $assignment->selectRaw('1')->from('mpp_hod_assignments')
                    ->where('mpp_hod_assignments.batch_id', $batchId)
                    ->where('mpp_hod_assignments.user_id', $userId)
                    ->whereColumn('mpp_hod_assignments.division', 'mpp_positions.division');
            })
            ->whereExists(function ($role) use ($userId) {
                $role->selectRaw('1')->from('mpp_user_roles')
                    ->where('user_id', $userId)->where('role', UserRole::HOD);
            });
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class, 'batch_id');
    }
    public function baseline(): BelongsTo
    {
        return $this->belongsTo(BaselinePosition::class, 'baseline_position_id');
    }
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(HodAssignment::class, 'hod_assignment_id');
    }
    public function sourceImport(): BelongsTo
    {
        return $this->belongsTo(MppImport::class, 'import_id');
    }
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

}
