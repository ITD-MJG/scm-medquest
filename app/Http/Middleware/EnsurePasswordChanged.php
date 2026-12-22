<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $user->requiresPasswordChange()) {
            return redirect()
                ->route('app.password.first')
                ->with('password_change_required', 'You must change your password before continuing to use the system.');
        }

        return $next($request);
    }
}
