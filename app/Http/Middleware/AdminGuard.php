<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class AdminGuard
{
    public function handle($request, Closure $next)
    {
        config(['auth.guards.admin' => ['driver' => 'session', 'provider' => 'admins'],
            'auth.providers.admins' => ['driver' => 'eloquent', 'model' => \App\Models\Admin::class]]);
        if (! $request->is('admin/login') && ! Auth::guard('admin')->check()) return redirect('/admin/login');
        return $next($request);
    }
}
