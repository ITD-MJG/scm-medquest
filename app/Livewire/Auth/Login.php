<?php

namespace App\Livewire\Auth;

use App\Enums\LoginResult;
use App\Services\AccountAuthenticator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Layout('components.layouts.guest', ['title' => 'Sign in'])]
#[Title('Sign in')]
class Login extends Component
{
    public const MAX_ATTEMPTS = 5;

    public const DECAY_SECONDS = 60;

    // Per address, high enough for an office behind one IP.
    public const MAX_ATTEMPTS_PER_IP = 30;

    public string $login = '';

    public string $password = '';

    public bool $remember = false;

    public function authenticate(): void
    {
        $this->resetErrorBag();

        $validated = $this->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $login = trim((string) $validated['login']);
        $throttleKey = $this->throttleKey($login);

        $ipKey = 'login-ip:'.request()->ip();
        $blockedKey = match (true) {
            RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS) => $throttleKey,
            RateLimiter::tooManyAttempts($ipKey, self::MAX_ATTEMPTS_PER_IP) => $ipKey,
            default => null,
        };

        if ($blockedKey !== null) {
            $seconds = RateLimiter::availableIn($blockedKey);
            $this->addError('login', "Too many login attempts. Please try again in {$seconds} seconds.");
            $this->reset('password');

            return;
        }

        try {
            $result = app(AccountAuthenticator::class)->attempt(
                $login,
                (string) $validated['password'],
                $this->remember,
            );
        } catch (Throwable $exception) {
            report($exception);
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);
            RateLimiter::hit($ipKey, self::DECAY_SECONDS);
            $this->addError('login', LoginResult::INVALID->message());
            $this->reset('password');

            return;
        }

        if ($result !== LoginResult::SUCCESS) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);
            RateLimiter::hit($ipKey, self::DECAY_SECONDS);
            $this->addError('login', $result->message());
            $this->reset('password');

            return;
        }

        RateLimiter::clear($throttleKey);
        $this->reset('password');

        if (auth()->user()?->requiresPasswordChange()) {
            $this->redirect(url('/next/first-time-password-change'));

            return;
        }

        $this->redirectIntended(route('app.dashboard'));
    }

    public function render(): View
    {
        return view('livewire.auth.login');
    }

    private function throttleKey(string $login): string
    {
        return 'login:'.Str::lower($login).'|'.request()->ip();
    }
}
