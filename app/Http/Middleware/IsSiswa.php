<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsSiswa
{
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check() && auth()->user()->id_role == 2) {
            return $next($request);
        }

        return redirect()->route('dashboard')->with('error', 'Akses hanya untuk siswa.');
    }
}
