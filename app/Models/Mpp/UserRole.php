<?php

namespace App\Models\Mpp;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserRole extends Model
{
    protected $table = 'mpp_user_roles';

    protected $fillable = [
        'user_id',
        'role',
    ];

    public const HROD = 'hrod';
    public const HOD = 'hod';
    public const CNB = 'cnb';
    public const FINANCE = 'finance';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

}
