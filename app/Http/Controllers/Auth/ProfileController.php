<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AccountAuthenticator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('auth.profile', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user), 'ends_with:'.AccountAuthenticator::ALLOWED_EMAIL_DOMAIN],
            'password' => ['nullable', 'confirmed', Password::default()],
        ]);

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data);

        if (isset($data['password'])) {
            // Filament's AuthenticateSession would log out on the old hash.
            $request->session()->forget('password_hash_web');
        }

        return redirect()->route('app.profile')->with('status', 'Profile updated successfully');
    }
}
