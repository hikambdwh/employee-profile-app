<?php

namespace App\Http\Controllers\Mpp;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ApplicationPortalController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $profileRoute = $user->can('access-admin-pages') ? 'dashboard'
            : ($user->can('access-employee-form') ? 'employee.form' : null);

        if ($user->can('access-mpp')) {
            if (!$profileRoute) {
                return redirect()->route('mpp.dashboard');
            }

            return view('mpp.portal', compact('profileRoute'));
        }

        // Preserve legacy home redirects.
        if ($user->isEmployee()) {
            return redirect()->route('employee.form');
        }

        abort_unless($profileRoute, 403, 'Akun belum memiliki role yang valid.');
        return redirect()->route($profileRoute);
    }
}
