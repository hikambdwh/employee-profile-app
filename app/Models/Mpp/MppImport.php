<?php

namespace App\Models\Mpp;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MppImport extends Model
{
    protected $table = 'mpp_imports';

    protected $fillable = [
        'batch_id',
        'original_filename',
        'file_path',
        'status',
        'total_rows',
        'success_rows',
        'failed_rows',
        'error_details',
        'uploaded_by',
        'completed_at',
    ];

    protected $casts = [
        'error_details' => 'array',
        'completed_at' => 'datetime',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class, 'batch_id');
    }
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

}
