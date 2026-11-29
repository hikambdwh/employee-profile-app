<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Source extends Model
{
    use HasFactory;

    protected $fillable = ['job_level_code', 'employee_level_name', 'source'];

    public function employees(): HasMany
    {
        return $this->hasMany(
            employee_details::class,
            'job_level_code',
            'job_level_code'
        );
    }
}
