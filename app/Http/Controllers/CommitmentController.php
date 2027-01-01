<?php

namespace App\Http\Controllers;

use App\Models\AidRequest;
use App\Models\Commitment;
use App\Services\StatusTransitionService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class CommitmentController extends Controller
{
    public function __construct(private StatusTransitionService $transitions) {}

    /**
     * Provider's own commitments table (FR8).
     */
    public function index(Request $request)
    {
        $commitments = Commitment::with('aidRequest.category', 'aidRequest.requester')
            ->where('provider_id', $request->user()->user_id)
            ->orderByDesc('committed_at')
            ->get();

        return view('commitments.index', ['commitments' => $commitments]);
    }

    /**
     * FR7 + FR9: only VERIFIED providers may commit, and only to OPEN requests.
     * The partial unique index in the database is the backstop against
     * a second active commitment on the same request.
     */
    public function store(Request $request, AidRequest $aidRequest)
    {
        if (! $request->user()->isVerified()) {
            return back()->with('error', 'Your provider account is not verified yet. An administrator must approve it before you can commit to requests.');
        }

        if (! $aidRequest->isOpen()) {
            return back()->with('error', 'This request is no longer open.');
        }

        $commitment = new Commitment([
            'provider_id' => $request->user()->user_id,
            'request_id' => $aidRequest->request_id,
            'commitment_status' => 'PENDING',
            'committed_at' => now(),
        ]);

        try {
            $this->transitions->commit($aidRequest, $commitment);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        } catch (UniqueConstraintViolationException $e) {
            // Final backstop for the double-commit race: if two commits ever
            // interleave past the row lock, the partial unique index rejects
            // the loser — translate that into a graceful message instead of
            // a 500 error page.
            return back()->with('error', 'Another provider has just committed to this request.');
        }

        return redirect()->route('commitments.index')
            ->with('status', 'Commitment recorded. Please update the status as the aid moves.');
    }

    /**
     * FR8: providers update their own commitments through
     * PENDING -> IN_TRANSIT -> DELIVERED, or cancel them.
     */
    public function update(Request $request, Commitment $commitment)
    {
        $this->authorize('manage', $commitment);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['IN_TRANSIT', 'DELIVERED', 'CANCELLED'])],
        ]);

        try {
            $this->transitions->updateCommitmentStatus($commitment, $validated['status']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Commitment status updated.');
    }
}
