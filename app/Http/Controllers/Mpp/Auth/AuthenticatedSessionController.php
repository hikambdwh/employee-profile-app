<?php

namespace App\Http\Controllers\Mpp\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            if ($request->user()->can('access-mpp')) {
                return redirect()->route('mpp.dashboard');
            }

            // Shared web guard: an existing session cannot authenticate a second account.
            return view('mpp.auth.switch-account');
        }

        return view('mpp.auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        if (!$request->user()->can('access-mpp')) {
            $this->endSession($request);

            return redirect()->route('mpp.login')
                ->withErrors(['employee_id' => 'Akun ini tidak memiliki akses MPP. Hubungi HROD.'])
                ->withInput($request->only('employee_id'));
        }

        $request->session()->regenerate();
        $request->session()->forget('url.intended');

        return redirect()->route(
            $request->user()->can('manage-mpp') ? 'mpp.dashboard' : 'mpp.hod.index'
        );
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->endSession($request);

        return redirect()->route('mpp.login');
    }

    private function endSession(Request $request): void
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
