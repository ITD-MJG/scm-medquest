<?php

namespace App\Support;

use Illuminate\Http\Request;

class LoginRoute
{
    /** Two login pages exist until cutover. */
    public static function for(Request $request): string
    {
        return route($request->is('next', 'next/*') ? 'app.login' : 'filament.dashboard.auth.login');
    }
}
