@extends('mpp.layouts.app')
@section('title', 'Create MPP account')
@section('content')
    <div>
        <a href="{{ route('mpp.users.index') }}" class="text-sm font-semibold text-kanmo-700">&larr; User Management</a>
        <h1 class="mt-3 text-3xl font-bold">Create MPP account</h1>
        <p class="mt-2 text-sm text-slate-600">Create an account only if no existing user account is available.</p>
    </div>
    <form method="POST" action="{{ route('mpp.users.store') }}" class="kanmo-card max-w-2xl space-y-5 p-6">
        @csrf
        @if ($errors->any())
            <div role="alert" class="rounded-xl bg-rose-50 p-4 text-sm text-rose-800">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div><label class="kanmo-label" for="name">Full name</label><input class="kanmo-input" id="name"
                name="name" value="{{ old('name') }}" maxlength="255" required></div>
        <div><label class="kanmo-label" for="employee_id">Employee ID</label><input class="kanmo-input" id="employee_id"
                name="employee_id" value="{{ old('employee_id') }}" maxlength="20" required></div>
        <div><label class="kanmo-label" for="email">Email</label><input class="kanmo-input" type="email" id="email"
                name="email" value="{{ old('email') }}" maxlength="255" required></div>
        <div><label class="kanmo-label" for="role">MPP role</label><select class="kanmo-select" id="role"
                name="role" required>
                <option value="hod" @selected(old('role', 'hod') === 'hod')>HOD</option>
                <option value="hrod" @selected(old('role') === 'hrod')>HROD</option>
            </select></div>
        <div><label class="kanmo-label" for="password">Password</label><input class="kanmo-input" type="password"
                id="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" required>
            <p class="kanmo-help">At least 12 characters, uppercase, lowercase, number and symbol. Share securely.</p>
        </div>
        <div><label class="kanmo-label" for="password_confirmation">Confirm password</label><input class="kanmo-input"
                type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password"
                required></div>
        <button class="kanmo-btn-primary" type="submit">Create account</button>
    </form>
@endsection
