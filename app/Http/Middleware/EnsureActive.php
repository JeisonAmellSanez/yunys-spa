<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->active) {
            Auth::logout();

            return redirect()->route('login')->withErrors([
                'email' => 'Esta cuenta está inactiva. Comunícate con administración.',
            ]);
        }

        return $next($request);
    }
}
