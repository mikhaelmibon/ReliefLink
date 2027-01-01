<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAidRequestRequest;
use App\Models\AidRequest;
use App\Models\Category;
use App\Services\StatusTransitionService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class AidRequestController extends Controller
{
    public function __construct(private StatusTransitionService $transitions) {}

    /**
     * Requester dashboard: the user's own requests (FR5).
     */
    public function index(Request $request)
    {
        $requests = AidRequest::with('category', 'activeCommitment.provider')
            ->where('requester_id', $request->user()->user_id)
            ->latest()
            ->get();

        $stats = [
            'open' => $requests->where('request_status', 'OPEN')->count(),
            'committed' => $requests->where('request_status', 'COMMITTED')->count(),
            'fulfilled' => $requests->where('request_status', 'FULFILLED')->count(),
            'total' => $requests->count(),
        ];

        return view('requests.index', ['requests' => $requests, 'stats' => $stats]);
    }

    public function create()
    {
        return view('requests.create', [
            'categories' => Category::active()->orderBy('name')->get(),
        ]);
    }

    /**
     * FR4: create an aid request with title, category, quantity,
     * urgency level and location.
     */
    public function store(StoreAidRequestRequest $request)
    {
        $aidRequest = AidRequest::create([
            ...$request->validated(),
            'requester_id' => $request->user()->user_id,
            'request_status' => 'OPEN',
        ]);

        return redirect()->route('requests.show', $aidRequest)
            ->with('status', 'Aid request posted. Providers can now see it.');
    }

    /**
     * Shared detail page — requester, provider and admin all view requests here,
     * with role-dependent actions rendered in the view.
     */
    public function show(AidRequest $aidRequest, Request $request)
    {
        // A REMOVED (moderated) request must not remain reachable by direct
        // URL — only the administrator and the owner can still open it.
        // Otherwise moderation could be bypassed by sharing the link (FR10).
        if ($aidRequest->request_status === 'REMOVED') {
            $user = $request->user();
            $isOwner = $user->isRequester() && $aidRequest->requester_id === $user->user_id;
            abort_unless($user->isAdmin() || $isOwner, 404);
        }

        $aidRequest->load('category', 'requester', 'activeCommitment.provider', 'commitments.provider');

        return view('requests.show', ['aidRequest' => $aidRequest]);
    }

    public function edit(AidRequest $aidRequest)
    {
        $this->authorize('manage', $aidRequest);

        if (! $aidRequest->isOpen()) {
            return redirect()->route('requests.show', $aidRequest)
                ->with('error', 'Only OPEN requests can be edited.');
        }

        return view('requests.edit', [
            'aidRequest' => $aidRequest,
            'categories' => Category::active()->orderBy('name')->get(),
        ]);
    }

    public function update(StoreAidRequestRequest $request, AidRequest $aidRequest)
    {
        $this->authorize('manage', $aidRequest);

        if (! $aidRequest->isOpen()) {
            return redirect()->route('requests.show', $aidRequest)
                ->with('error', 'Only OPEN requests can be edited.');
        }

        $aidRequest->update($request->validated());

        return redirect()->route('requests.show', $aidRequest)->with('status', 'Request updated.');
    }

    /**
     * FR5: requesters can cancel (withdraw) their own requests while OPEN.
     */
    public function withdraw(Request $request, AidRequest $aidRequest)
    {
        $this->authorize('manage', $aidRequest);

        try {
            $this->transitions->withdrawRequest($aidRequest);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('requests.index')->with('status', 'Request withdrawn.');
    }

    /**
     * FR5: requesters mark their own request as received once aid arrives.
     */
    public function markReceived(Request $request, AidRequest $aidRequest)
    {
        $this->authorize('manage', $aidRequest);

        try {
            $this->transitions->markRequestReceived($aidRequest);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('requests.show', $aidRequest)
            ->with('status', 'Request marked as fulfilled. Thank you for confirming.');
    }
}
