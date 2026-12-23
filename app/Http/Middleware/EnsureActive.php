<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureActive
{
    public function handle(Request $request, Closure $next)
    {
        if (auth()->check() && ! auth()->user()->is_active) {
            auth()->logout();
            $request->session()->invalidate();
            return redirect('/login')->withErrors(['email' => 'This account is deactivated.']);
        }
        $response = $next($request);
        foreach (['X-Frame-Options' => 'DENY', 'X-Content-Type-Options' => 'nosniff', 'Referrer-Policy' => 'same-origin'] as $k => $v) $response->headers->set($k, $v);
        return $response;
    }
}

