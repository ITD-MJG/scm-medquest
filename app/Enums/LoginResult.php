<?php

namespace App\Enums;

enum LoginResult
{
    case SUCCESS;
    case INVALID;
    case INACTIVE;
    case FORBIDDEN;

    public function message(): string
    {
        return match ($this) {
            self::SUCCESS => '',
            self::INVALID => 'These credentials do not match our records.',
            self::INACTIVE => 'Your account is deactivated. Please contact administrator.',
            self::FORBIDDEN => 'Only Medquest email addresses (@medquest.co.id) are allowed to sign in.',
        };
    }
}
