<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountAuthenticator;
use App\Support\SignatureImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
            'signature_data' => ['bail', 'nullable', 'string', 'max:1500000', 'starts_with:data:image/png;base64,'],
            'signature_file' => ['bail', 'nullable', 'file', 'mimes:png,jpg,jpeg', 'max:2048',
                'dimensions:max_width='.SignatureImage::MAX_SOURCE.',max_height='.SignatureImage::MAX_SOURCE],
        ]);

        $png = $this->signaturePng($data['signature_file'] ?? null, $data['signature_data'] ?? null);
        $data = Arr::except($data, ['signature_data', 'signature_file']);

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $old = $user->signature;

        if ($png !== null) {
            $data['signature'] = 'signatures/'.Str::uuid().'.png';
            Storage::disk('local')->put($data['signature'], $png);
        }

        $user->update($data);

        if ($png !== null && $old) {
            Storage::disk('local')->delete($old);
        }

        if (isset($data['password'])) {
            // Filament's AuthenticateSession would log out on the old hash.
            $request->session()->forget('password_hash_web');
        }

        return redirect()->route('app.profile')->with('status', 'Profile updated successfully');
    }

    public function signature(Request $request): StreamedResponse
    {
        $path = $request->user()->signature;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, 'signature.png', ['Cache-Control' => 'private, no-store']);
    }

    public function destroySignature(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->signature) {
            Storage::disk('local')->delete($user->signature);
            $user->update(['signature' => null]);
        }

        return redirect()->route('app.profile')->with('status', 'Signature removed');
    }

    private function signaturePng(?UploadedFile $file, ?string $drawing): ?string
    {
        if ($file !== null) {
            $field = 'signature_file';
            $binary = $file->get();
        } elseif ($drawing !== null) {
            $field = 'signature_data';
            $binary = base64_decode(Str::after($drawing, ','), true) ?: '';
        } else {
            return null;
        }

        return SignatureImage::toPng($binary)
            ?? throw ValidationException::withMessages([$field => 'The signature image could not be read or is too large.']);
    }
}
