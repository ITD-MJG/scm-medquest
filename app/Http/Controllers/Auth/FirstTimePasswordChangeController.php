<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class FirstTimePasswordChangeController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->requiresPasswordChange()) {
            return redirect()->route('app.dashboard');
        }

        return view('auth.first-time-password-change', [
            'user' => $user,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->requiresPasswordChange()) {
            return redirect()->route('app.dashboard');
        }

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::default()],
        ]);

        $password = (string) $validated['password'];

        DB::transaction(function () use ($user, $password): void {
            $user->update([
                'password' => $password,
            ]);

            $user->markPasswordAsChanged();
        });

        $request->session()->regenerate();
        // Filament's AuthenticateSession would log out on the old hash.
        $request->session()->forget('password_hash_web');

        return redirect()
            ->route('app.dashboard')
            ->with('status', 'Your password has been updated.');
    }
}
