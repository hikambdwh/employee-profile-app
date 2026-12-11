@extends('mpp.layouts.app')
@section('title', 'User Management')
@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold">User Management</h1>
            <p class="mt-2 text-sm text-slate-600">Manage MPP access without changing Profile Completion roles.</p>
        </div>
        <a class="kanmo-btn-primary" href="{{ route('mpp.users.create') }}">+ Create MPP account</a>
    </div>
    @if ($errors->any())
        <div role="alert" class="rounded-xl bg-rose-50 p-4 text-sm text-rose-800">{{ $errors->first() }}</div>
    @endif
    <div class="grid gap-4 sm:grid-cols-3">
        @foreach ($stats as $label => $count)
            <section class="kanmo-card p-5">
                <p class="text-sm text-slate-600">{{ $label }}</p>
                <p class="mt-2 text-3xl font-bold">{{ $count }}</p>
            </section>
        @endforeach
    </div>
    <section class="kanmo-card space-y-4 p-5">
        <h2 class="text-lg font-semibold">Find an existing account</h2>
        <form method="GET" action="{{ route('mpp.users.index') }}" class="flex flex-wrap items-end gap-3">
            <div class="min-w-0 flex-1"><label class="kanmo-label" for="q">Name, Employee ID (exact), or
                    email</label><input class="kanmo-input" id="q" name="q" value="{{ $q }}"
                    maxlength="100" required></div>
            <button class="kanmo-btn-primary">Search</button><a class="kanmo-btn-secondary"
                href="{{ route('mpp.users.index') }}">Reset</a>
        </form>
        @if ($q !== '')
            <p class="text-xs text-slate-500">Up to 30 matching accounts.</p>
            @forelse($matches as $user)
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 py-3">
                    <div>
                        <p class="font-semibold">{{ $user->name }}</p>
                        <p class="text-xs text-slate-500">{{ $user->employee_id ?? 'No Employee ID' }} · {{ $user->role }}
                        </p>
                        <p class="text-xs text-slate-500">MPP:
                            {{ $roles->get($user->id, collect())->pluck('role')->join(', ') ?: 'None' }}</p>
                    </div>
                    @include('mpp.users.grant')
                </div>
            @empty<p class="text-sm text-slate-500">No existing accounts found.</p>
            @endforelse
        @endif
    </section>
    <section class="kanmo-card space-y-4 p-5">
        <h2 class="text-lg font-semibold">MPP users</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-stone-200 text-slate-500">
                        <th class="p-3">User</th>
                        <th class="p-3">Existing role</th>
                        <th class="p-3">MPP access</th>
                        <th class="p-3">Grant additional role</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        <tr class="border-b border-stone-100 align-top">
                            <td class="p-3">
                                <p class="font-semibold">{{ $user->name }}</p>
                                <p class="text-xs text-slate-500">{{ $user->employee_id ?? '—' }}</p>
                            </td>
                            <td class="p-3">{{ $user->role }}</td>
                            <td class="space-y-2 p-3">
                                @foreach ($roles->get($user->id, collect()) as $membership)
                                    <div class="flex flex-wrap items-center gap-2"><span
                                            class="rounded-md bg-stone-100 px-2 py-1 text-xs font-semibold uppercase">{{ $membership->role }}</span>
                                        @if (in_array($membership->role, ['hrod', 'hod'], true) && !($membership->role === 'hrod' && $user->id === auth()->id()))
                                            <form method="POST"
                                                action="{{ route('mpp.users.revoke', [$user, $membership->role]) }}"
                                                onsubmit="return confirm('Remove this MPP role? The original account will remain.')">
                                                @csrf @method('DELETE')<button type="submit"
                                                    class="text-xs font-semibold text-rose-700">Remove</button></form>
                                        @endif
                                    </div>
                                @endforeach
                            </td>
                            <td class="p-3">@include('mpp.users.grant')</td>
                        </tr>
                    @empty<tr>
                            <td colspan="4" class="p-6 text-center text-slate-500">No MPP users.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>{{ $users->links() }}
    </section>
@endsection
