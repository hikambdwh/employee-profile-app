<?php

namespace App\Http\Controllers\Mpp;

use App\Http\Controllers\Controller;
use App\Models\Mpp\Batch;
use App\Models\Mpp\HodAssignment;
use App\Models\Mpp\UserRole;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class UserManagementController extends Controller
{
    private const ROLES = [UserRole::HROD, UserRole::HOD];

    public function index(Request $request)
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $q = trim($data['q'] ?? '');
        $users = User::query()->whereIn('id', UserRole::query()->select('user_id'))
            ->orderBy('name')->orderBy('id')->paginate(20, ['id', 'name', 'employee_id', 'email', 'role'], 'members_page')->withQueryString();
        $matches = $q === '' ? collect() : User::query()
            ->where(function ($query) use ($q) {
                $query->where('employee_id', $q)->orWhere('name', 'like', '%'.$q.'%')->orWhere('email', 'like', '%'.$q.'%');
            })->orderBy('name')->orderBy('id')->limit(30)->get(['id', 'name', 'employee_id', 'email', 'role']);
        $ids = $users->getCollection()->pluck('id')->merge($matches->pluck('id'))->unique();
        $roles = UserRole::query()->whereIn('user_id', $ids)->get()->groupBy('user_id');
        $stats = [
            'MPP users' => UserRole::query()->distinct()->count('user_id'),
            'HROD' => UserRole::where('role', UserRole::HROD)->count(),
            'HOD' => UserRole::where('role', UserRole::HOD)->count(),
        ];
        return view('mpp.users.index', compact('users', 'matches', 'roles', 'q', 'stats'));
    }

    public function create()
    {
        return view('mpp.users.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'employee_id' => ['required', 'string', 'max:20', Rule::unique('users', 'employee_id')],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', 'max:72', Password::min(12)->mixedCase()->numbers()->symbols(), function ($attribute, $value, $fail) {
                if (is_string($value) && strlen($value) > 72) {
                    $fail('Password must not exceed 72 bytes.');
                }
            }],
            'role' => ['required', Rule::in(self::ROLES)],
        ]);
        DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'], 'employee_id' => $data['employee_id'], 'email' => $data['email'],
                'password' => Hash::make($data['password']), 'role' => 'mpp_only',
            ]);
            UserRole::create(['user_id' => $user->id, 'role' => $data['role']]);
        });
        return redirect()->route('mpp.users.index')->with('success', 'MPP account created. Share credentials securely.');
    }

    public function grant(Request $request, User $user)
    {
        $data = $request->validate(['role' => ['required', Rule::in(self::ROLES)]]);
        DB::transaction(function () use ($user, $data) {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            if (!$user->employee_id) {
                throw ValidationException::withMessages(['role' => 'This account has no Employee ID and cannot sign in.']);
            }
            if ($user->role === 'employee' && !\App\Models\employee_details::query()->where('employee_id', $user->employee_id)->where('active', 1)->exists()) {
                throw ValidationException::withMessages(['role' => 'This employee account is inactive.']);
            }
            UserRole::firstOrCreate(['user_id' => $user->id, 'role' => $data['role']]);
        });
        return back()->with('success', 'MPP role granted.');
    }

    public function revoke(Request $request, User $user, string $role)
    {
        abort_unless(in_array($role, self::ROLES, true), 404);
        DB::transaction(function () use ($request, $user, $role) {
            // Coordinate with preparation's batch row locks.
            Batch::query()->whereNull('closed_at')->orderBy('id')->lockForUpdate()->get(['id']);
            // Serialize HROD removals and recheck the actor to prevent concurrent cross-revocation.
            $hrodIds = UserRole::query()->where('role', UserRole::HROD)->orderBy('id')->lockForUpdate()->get()->pluck('user_id');
            abort_unless($hrodIds->contains($request->user()->id), 403);
            User::query()->lockForUpdate()->findOrFail($user->id);
            $membership = UserRole::query()->where('user_id', $user->id)->where('role', $role)->lockForUpdate()->firstOrFail();
            if ($role === UserRole::HROD && $user->id === $request->user()->id) {
                throw ValidationException::withMessages(['role' => 'You cannot remove your own HROD access.']);
            }
            if ($role === UserRole::HOD && HodAssignment::query()->where('user_id', $user->id)
                ->whereHas('batch', fn ($query) => $query->whereNull('closed_at')->where('status', '!=', 'COMPLETED'))->exists()) {
                throw ValidationException::withMessages(['role' => 'This HOD has an assignment in an open batch. Resolve the assignment before removing access.']);
            }
            $membership->delete();
        }, 3);
        return back()->with('success', 'MPP role removed. The original user account was retained.');
    }
}
