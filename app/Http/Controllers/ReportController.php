<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    /**
     * FR12: each role sees the report for its own scope —
     * requesters and providers see their own summary, admins see system-wide.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $report = match (true) {
            $user->isAdmin() => $this->reports->systemWide(),
            $user->isProvider() => $this->reports->forProvider($user->user_id),
            default => $this->reports->forRequester($user->user_id),
        };

        return view('reports.index', [
            'report' => $report,
            'scope' => $user->isAdmin() ? 'System-wide' : 'My activity',
        ]);
    }
}
