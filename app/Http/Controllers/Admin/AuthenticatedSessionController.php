<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Show the admin login form.
     */
    public function create(): View
    {
        return view('admin.auth.login');
    }

    /**
     * Authenticate the admin and start their session.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        if (Gate::denies('access-admin-panel')) {
            $this->endSession($request);

            abort(403, 'Anda tidak dibenarkan mengakses panel admin.');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    /**
     * Log the admin out and destroy their session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $this->endSession($request);

        return redirect()->route('admin.login');
    }

    /**
     * Log out the current user, invalidate the session and rotate the CSRF token.
     */
    private function endSession(Request $request): void
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
