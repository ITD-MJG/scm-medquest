<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LogoutController extends Controller
{
    public const DENIED_MESSAGE = 'Access denied. You don\'t have permission to access that resource. Please log in again or contact your administrator.';

    /**
     * Handle logout specifically for 403 Forbidden errors.
     * This method handles both GET and POST requests.
     */
    public function logoutFrom403(Request $request): RedirectResponse
    {
        $user = Auth::user();

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($request->boolean('next') ? 'app.login' : 'filament.dashboard.auth.login')
            ->with('error', self::DENIED_MESSAGE);
    }
}
