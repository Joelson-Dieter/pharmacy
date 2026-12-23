<?php
namespace App\Http\Middleware;

use Closure;

class CheckSubscription
{
    public function handle($request, Closure $next)
    {
        abort_if(tenant('status') === 'suspended', 403, 'This account is suspended. Please contact your system provider.');
        return $next($request);
    }
}
