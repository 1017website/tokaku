<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TenantMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user?->tenant_id && $user->role !== 'superadmin' && $user->is_active && $user->tenant, 403);
        app()->instance('currentTenant', $user->tenant);
        view()->share('currentTenant', $user->tenant);

        return $next($request);
    }
}
