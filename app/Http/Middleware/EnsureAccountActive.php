<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\AccountAuthenticator;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        if ($user->isActive() && AccountAuthenticator::isAllowedEmail($user->email)) {
            return $next($request);
        }

        $message = $user->isActive()
            ? 'Only Medquest email addresses (@medquest.co.id) are allowed to sign in.'
            : 'Your account is deactivated. Please contact administrator.';

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('app.login')->with('error', $message);
    }
}
