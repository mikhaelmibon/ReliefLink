<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AidRequest;
use App\Services\StatusTransitionService;

class ModerationController extends Controller
{
    public function __construct(private StatusTransitionService $transitions) {}

    /**
     * FR10: admin removes fraudulent or duplicate requests.
     * Removed requests disappear from browsing and open-needs reports.
     */
    public function destroy(AidRequest $aidRequest)
    {
        $this->transitions->removeRequest($aidRequest);

        return back()->with('status', 'Request removed from public view.');
    }
}
