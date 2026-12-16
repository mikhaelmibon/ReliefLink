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
        $requests = AidRequest::with('category', 'requester')
            ->where('request_status', '<>', 'REMOVED')
            ->latest()
            ->get();

        $stats = [
            'pending_providers' => User::where('role', 'provider')->where('account_status', 'PENDING')->count(),
            'open' => $requests->where('request_status', 'OPEN')->count(),
            'committed' => $requests->where('request_status', 'COMMITTED')->count(),
            'fulfilled' => $requests->where('request_status', 'FULFILLED')->count(),
        ];

        return view('admin.dashboard', [
            'pendingProviders' => User::where('role', 'provider')->where('account_status', 'PENDING')->oldest()->get(),
            'allProviders' => User::where('role', 'provider')->orderBy('organization_name')->get(),
            'requests' => $requests,
            'stats' => $stats,
        ]);
    }
}
