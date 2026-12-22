<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Auth\LogoutController;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Log;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class HandleForbiddenAccess
{
    /**
     * Handle an incoming request.
     *
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Only apply to web requests, not API or AJAX requests
        if ($request->ajax() || $request->wantsJson() || str_starts_with($request->path(), 'api/')) {
            return $next($request);
        }

        try {
            $response = $next($request);

            // Check if response is a 403 error
            if ($response->getStatusCode() === 403) {
                // Log the forbidden access attempt
                Log::warning('Forbidden access attempt', [
                    'user_id' => Auth::check() ? Auth::id() : null,
                    'ip' => $request->ip(),
                    'url' => $request->fullUrl(),
                    'method' => $request->method(),
                ]);

                // Redirect to logout with 403 flag
                return $this->deny($request);
            }

            return $response;
        } catch (AccessDeniedHttpException $e) {
            // Handle thrown 403 exceptions
            Log::warning('Access denied exception', [
                'user_id' => Auth::check() ? Auth::id() : null,
                'ip' => $request->ip(),
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'message' => $e->getMessage(),
            ]);

            // Redirect to logout with 403 flag
            return $this->deny($request);
        }
    }

    private function deny(Request $request): Response
    {
        if (! $request->is('next', 'next/*')) {
            return redirect()->route('logout.403');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('app.login')->with('error', LogoutController::DENIED_MESSAGE);
    }
}
