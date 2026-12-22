<?php

namespace App\Services;

use App\Enums\LoginResult;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AccountAuthenticator
{
    public const ALLOWED_EMAIL_DOMAIN = '@medquest.co.id';

    public function attempt(string $login, string $password, bool $remember = false): LoginResult
    {
        $login = trim($login);

        if ($login === '') {
            return LoginResult::INVALID;
        }

        foreach ($this->findCandidates($login) as $candidate) {
            if (! Hash::check($password, $candidate->password)) {
                continue;
            }

            if (! $candidate->isActive()) {
                return LoginResult::INACTIVE;
            }

            if (! self::isAllowedEmail($candidate->email)) {
                return LoginResult::FORBIDDEN;
            }

            Auth::login($candidate, $remember);
            session()->regenerate();

            return LoginResult::SUCCESS;
        }

        return LoginResult::INVALID;
    }

    public static function isAllowedEmail(?string $email): bool
    {
        return is_string($email) && str_ends_with(strtolower($email), self::ALLOWED_EMAIL_DOMAIN);
    }

    /**
     * @return Collection<int, User>
     */
    private function findCandidates(string $login): Collection
    {
        if (filter_var($login, FILTER_VALIDATE_EMAIL)) {
            return User::query()
                ->whereRaw('LOWER(email) = ?', [strtolower($login)])
                ->limit(2)
                ->get();
        }

        $byUsername = User::query()
            ->where('username', $login)
            ->limit(2)
            ->get();

        if ($byUsername->isNotEmpty()) {
            return $byUsername;
        }

        if (strlen($login) <= 4) {
            return User::query()
                ->where('initial', $login)
                ->get();
        }

        return collect();
    }
}
