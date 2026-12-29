<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\ActivityLog;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminOperations
{
    public function handle(Request $request, Closure $next): Response
    {
        $actor = $request->user();
        $route = $request->route()?->getName();
        $support = $request->session()->get('support');
        if ($support && $route !== 'logout') {
            return $this->support($request, $next, $actor, $support);
        }
        if ($actor && $request->routeIs('superadmin.*')) {
            abort_unless($actor->is_active && ! $actor->tenant_id, 403);
        }

        if ($request->isMethodSafe() || ! $route || $route === 'tenant.promo.calculate') {
            return $next($request);
        }

        $result = 'gagal';
        try {
            $response = $next($request);
            if ($response->getStatusCode() < 400 && ! array_intersect(['error', 'errors'], $request->session()->get('_flash.new', []))) {
                $result = 'berhasil';
            }

            return $response;
        } finally {
            $actor ??= $request->user();
            // Successful support entry was recorded before switching context, including the reason.
            if ($actor && ! ($route === 'superadmin.support.start' && $result === 'berhasil')) {
                $args = $request->route()->parameters();
                $tenant = $args['tenant'] ?? null;
                $tenantId = $tenant instanceof Model ? $tenant->getKey() : (is_numeric($tenant) ? (int) $tenant : null);
                if (($args['invoice'] ?? null) instanceof Model) {
                    $tenantId = $args['invoice']->tenant_id;
                }
                $target = collect($args)->map(fn ($v, $k) => $k.' #'.($v instanceof Model ? $v->getKey() : $v))->implode(' · ');
                ActivityLog::attempt($actor, $route, $target, $tenantId ?? ($support['tenant'] ?? null), $result);
            }
        }
    }

    private function support(Request $request, Closure $next, ?User $admin, array $support): Response
    {
        $valid = $admin && $admin->role === 'superadmin' && ! $admin->tenant_id && $admin->is_active && $admin->id === $support['admin'];
        $exit = $request->routeIs('support.exit');
        $owner = $valid ? User::with('tenant')->where('tenant_id', $support['tenant'])
            ->where('role', 'owner')->where('is_active', true)->find($support['owner']) : null;
        if ($exit || ! $owner?->tenant?->isActive() || now()->timestamp >= $support['until']) {
            $request->session()->forget('support');
            $request->session()->regenerate(true);
            if (! $valid) {
                return redirect()->route('login');
            }
            ActivityLog::attempt($admin, $exit ? 'support.exit' : 'support.expired', null, $support['tenant'], 'berhasil');

            return redirect()->route('superadmin.tenants.detail', $support['tenant'])->with('success', 'Sesi bantuan selesai.');
        }

        if (! $request->isMethodSafe() || ! $request->routeIs('tenant.*', 'home')) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Mode bantuan hanya untuk melihat.'], 403);
            }

            return redirect()->route('tenant.dashboard')->with('error', 'Keluar dari mode bantuan untuk melanjutkan.');
        }

        // Switch only for this request. No owner credentials or remember cookie are issued.
        Auth::setUser($owner);
        try {
            return $next($request);
        } finally {
            Auth::setUser($admin);
        }
    }
}
