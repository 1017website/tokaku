<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Services\ActivityLog;
use Illuminate\Http\Request;

class SupportController extends Controller
{
    public function start(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'current_password'],
            'reason' => 'required|string|min:5|max:200',
        ], ['password.current_password' => 'Password superadmin salah.']);
        $admin = $request->user();
        abort_unless($admin->is_active && ! $admin->tenant_id, 403);
        $owner = $tenant->activeOwners()->first();
        if (! $tenant->isActive() || ! $owner) {
            return back()->with('error', 'Tenant dan akun owner harus aktif.');
        }

        ActivityLog::record($admin, 'superadmin.support.start', "Owner #$owner->id · ".$data['reason'], $tenant->id);
        $request->session()->regenerate(true);
        $request->session()->put('support', [
            'admin' => $admin->id, 'tenant' => $tenant->id, 'owner' => $owner->id,
            'until' => now()->addMinutes(15)->timestamp,
        ]);

        return redirect()->route('tenant.dashboard');
    }
}
