<?php

namespace Workbench\App\Http;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Workbench\App\Models\User;

/**
 * Workbench only: the demo panel opens signed in, so a browser check needs no login form.
 */
class AutoLogin
{
    public function handle(Request $request, Closure $next)
    {
        if (! Auth::check() && ($user = User::first())) {
            Auth::login($user);
        }

        return $next($request);
    }
}
