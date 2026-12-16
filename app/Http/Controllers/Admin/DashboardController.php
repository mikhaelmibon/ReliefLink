<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AidRequest;
use App\Models\User;

class DashboardController extends Controller
{
    /**
     * Admin home: pending provider verification queue (FR9)
     * plus the moderation list of visible requests (FR10).
     */
    public function index()
    {
        return view('admin.dashboard', [
            'pendingProviders' => User::where('role', 'provider')->where('account_status', 'PENDING')->oldest()->get(),
            'allProviders' => User::where('role', 'provider')->orderBy('organization_name')->get(),
            'requests' => AidRequest::with('category', 'requester')
                ->where('request_status', '<>', 'REMOVED')
                ->latest()
                ->get(),
        ]);
    }
}
