@php($available = collect(['hrod', 'hod'])->diff($roles->get($user->id, collect())->pluck('role')))
@if ($available->isNotEmpty() && $user->employee_id)
    <form method="POST" action="{{ route('mpp.users.grant', $user) }}" class="flex flex-wrap items-center gap-2">
        @csrf
        <select class="kanmo-select max-w-36" name="role" aria-label="Role for {{ $user->name }}" required>
            @foreach ($available as $role)
                <option value="{{ $role }}">{{ strtoupper($role) }}</option>
            @endforeach
        </select>
        <button class="kanmo-btn-secondary" type="submit">Grant role</button>
    </form>
@else<span
        class="text-xs text-slate-500">{{ $user->employee_id ? 'All available roles granted' : 'Employee ID required' }}</span>
@endif
