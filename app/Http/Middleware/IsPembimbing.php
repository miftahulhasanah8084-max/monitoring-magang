<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsPembimbing
{
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check() && in_array((int) auth()->user()->id_role, [1, 3], true)) {
            return $next($request);
        }

        return redirect()->route('dashboard')->with('error', 'Akses hanya untuk pembimbing.');
    }
}
