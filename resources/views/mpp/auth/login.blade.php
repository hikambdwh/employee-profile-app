@extends('mpp.layouts.guest')
@section('title', 'Log in to MPP')
@section('content')
<h2>Log in to MPP</h2>
<p class="mpp-intro">Use your Kanmo employee account.</p>
@if(session('status'))<p class="mpp-flash" role="status">{{ session('status') }}</p>@endif
@if($errors->any())<ul class="mpp-error" role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
<form action="{{ route('mpp.login.store') }}" method="POST" data-login-form class="space-y-5">
    @csrf
    <div><label class="kanmo-label" for="employee_id">Employee ID / NIP</label>
        <input class="kanmo-input" id="employee_id" name="employee_id" value="{{ old('employee_id') }}" autocomplete="username" maxlength="20" required autofocus></div>
    <div><label class="kanmo-label" for="password">Password</label>
        <div class="mpp-password"><input class="kanmo-input" id="password" type="password" name="password" autocomplete="current-password" required>
        <button type="button" data-password-toggle aria-pressed="false" aria-label="Show password"><span data-eye-open>Show</span><span class="hidden" data-eye-closed>Hide</span></button></div></div>
    @if(config('services.recaptcha.enabled'))
        <input type="hidden" name="g-recaptcha-response" data-recaptcha-token>
        <p role="alert" class="hidden mpp-error" data-recaptcha-error>Verification failed. Please try again.</p>
    @endif
    <button type="submit" class="kanmo-btn-primary w-full" data-login-button><span class="hidden mpp-spinner" data-login-spinner aria-hidden="true"></span><span data-login-label>Log In</span></button>
</form>
<p class="mpp-login-help">For sign-in assistance, contact HROD.</p>
<a class="mpp-back" href="{{ route('home') }}">← Application Portal</a>
@endsection

    @push('scripts')
        @if (config('services.recaptcha.enabled'))
            <script src="https://www.google.com/recaptcha/api.js?render={{ rawurlencode((string) config('services.recaptcha.site_key')) }}" async defer></script>
        @endif
        <script>
            document.addEventListener("DOMContentLoaded", function () {
                const form = document.querySelector("[data-login-form]");
                const passwordInput = document.querySelector("#password");
                const toggle = document.querySelector("[data-password-toggle]");
                const eyeOpen = document.querySelector("[data-eye-open]");
                const eyeClosed = document.querySelector("[data-eye-closed]");
                const loginButton = document.querySelector("[data-login-button]");
                const loginSpinner = document.querySelector("[data-login-spinner]");
                const loginLabel = document.querySelector("[data-login-label]");

                toggle?.addEventListener("click", function () {
                    const isVisible = passwordInput.type === "text";

                    passwordInput.type = isVisible ? "password" : "text";
                    toggle.setAttribute("aria-pressed", String(!isVisible));
                    toggle.setAttribute(
                        "aria-label",
                        isVisible ? "Show password" : "Hide password"
                    );

                    eyeOpen?.classList.toggle("hidden", !isVisible);
                    eyeClosed?.classList.toggle("hidden", isVisible);
                });

                let submitting = false;
                form?.addEventListener("submit", async function (event) {
                    event.preventDefault();
                    if (submitting) return;
                    if (!form.checkValidity()) {
                        return;
                    }

                    submitting = true;
                    loginButton.disabled = true;
                    loginSpinner?.classList.remove("hidden");

                    if (loginLabel) {
                        loginLabel.textContent = "Signing In";
                    }

                    const tokenInput = form.querySelector("[data-recaptcha-token]");
                    const error = form.querySelector("[data-recaptcha-error]");
                    error?.classList.add("hidden");

                    try {
                        if (tokenInput) {
                            tokenInput.value = "";
                            const token = await new Promise((resolve, reject) => {
                                const timer = setTimeout(() => reject(new Error("reCAPTCHA timeout")), 10000);
                                if (!window.grecaptcha) {
                                    clearTimeout(timer);
                                    reject(new Error("reCAPTCHA unavailable"));
                                    return;
                                }
                                window.grecaptcha.ready(() => {
                                    Promise.resolve().then(() => window.grecaptcha.execute(
                                        {{ Illuminate\Support\Js::from(config('services.recaptcha.site_key')) }},
                                        { action: "login" }
                                    )).then(resolve, reject).finally(() => clearTimeout(timer));
                                });
                            });
                            if (!token) throw new Error("Empty reCAPTCHA token");
                            tokenInput.value = token;
                        }
                        HTMLFormElement.prototype.submit.call(form);
                    } catch (exception) {
                        error?.classList.remove("hidden");
                        submitting = false;
                        loginButton.disabled = false;
                        loginSpinner?.classList.add("hidden");
                        if (loginLabel) loginLabel.textContent = "Log In";
                    }
                });
            });
        </script>
    @endpush
