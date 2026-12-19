<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check() && auth()->user()->id_role == 1) {
            return $next($request);
        }

        return redirect()->route('dashboard')->with('error', 'Akses hanya untuk admin.');
    }
}
