<?php

namespace App\Providers;

use App\Models\User;
use App\Models\Mpp\UserRole;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        //
    ];

    public function boot(): void
    {
        Gate::define('access-mpp', fn (User $user): bool =>
            UserRole::query()->where('user_id', $user->id)
                ->whereIn('role', [UserRole::HROD, UserRole::HOD])->exists()
        );

        Gate::define('manage-mpp', fn (User $user): bool =>
            UserRole::query()->where('user_id', $user->id)
                ->where('role', UserRole::HROD)->exists()
        );

        Gate::define('access-mpp-hod', fn (User $user): bool =>
            UserRole::query()->where('user_id', $user->id)
                ->where('role', UserRole::HOD)->exists()
        );

        Gate::define(
            'access-admin-pages',
            function (User $user): bool {
                return in_array(
                    $user->role,
                    ['admin', 'od'],
                    true
                );
            }
        );

        Gate::define(
            'access-employee-form',
            function (User $user): bool {
                return $user->role === 'employee'
                    && filled($user->employee_id);
            }
        );
    }
}
