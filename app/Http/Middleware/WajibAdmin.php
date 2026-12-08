<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Panel admin hanya dapat dibuka oleh admin yang sudah masuk (sesi admin, P05). */
class WajibAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::guard('admin')->check()) {
            return redirect()->route('admin.login')
                ->with('flash', ['galat', 'Silakan masuk sebagai admin terlebih dahulu.']);
        }

        return $next($request);
    }
}
