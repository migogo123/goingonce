<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// Corre antes das rotas /admin: só deixa passar administradores (US48).
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
       //Admin 

        if (Auth::guard('admin')->check()) {
            Auth::shouldUse('admin');
            return $next($request);
        }

       // User normal
        if (Auth::guard('web')->check()) {
            abort(403);
        }

        return redirect()->route('login');
    }
}
