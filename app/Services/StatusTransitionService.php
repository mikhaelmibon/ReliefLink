<?php

namespace App\Services;

use App\Models\AidRequest;
use App\Models\Commitment;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Central enforcement of the request and commitment lifecycles.
 *
 * Request:    OPEN -> COMMITTED -> FULFILLED, OPEN -> WITHDRAWN, any -> REMOVED
 * Commitment: PENDING -> IN_TRANSIT -> DELIVERED, PENDING/IN_TRANSIT -> CANCELLED
 *
 * All lifecycle logic lives here so that invalid jumps (e.g. OPEN -> FULFILLED)
 * are rejected in exactly one place (supports TC04).
 */
class StatusTransitionService
{
    public function commit(AidRequest $request, Commitment $commitment): void
    {
        if (! $request->isOpen()) {
            throw new InvalidArgumentException('Only OPEN requests can receive a commitment.');
        }

        DB::transaction(function () use ($request, $commitment) {
            $commitment->save();
            $request->update(['request_status' => 'COMMITTED']);
        });
    }

    public function updateCommitmentStatus(Commitment $commitment, string $newStatus): void
    {
        $allowed = match ($commitment->commitment_status) {
            'PENDING' => ['IN_TRANSIT', 'CANCELLED'],
            'IN_TRANSIT' => ['DELIVERED', 'CANCELLED'],
            default => [],
        };

        if (! in_array($newStatus, $allowed, true)) {
            throw new InvalidArgumentException(
                "Cannot move a commitment from {$commitment->commitment_status} to {$newStatus}."
            );
        }

        DB::transaction(function () use ($commitment, $newStatus) {
            $timestampColumn = match ($newStatus) {
                'IN_TRANSIT' => 'in_transit_at',
                'DELIVERED' => 'delivered_at',
                'CANCELLED' => 'cancelled_at',
            };

            $commitment->update([
                'commitment_status' => $newStatus,
                $timestampColumn => now(),
            ]);

            // A cancelled commitment releases the request back to OPEN (TC07).
            if ($newStatus === 'CANCELLED') {
                $commitment->aidRequest()->update(['request_status' => 'OPEN']);
            }
        });
    }

    public function markRequestReceived(AidRequest $request): void
    {
        // OPEN -> FULFILLED is an invalid jump: aid must be committed and
        // delivered before the requester can confirm receipt (TC04).
        if ($request->request_status !== 'COMMITTED') {
            throw new InvalidArgumentException('Only COMMITTED requests can be marked as received.');
        }

        $commitment = $request->activeCommitment;

        if (! $commitment || $commitment->commitment_status !== 'DELIVERED') {
            throw new InvalidArgumentException('The provider has not marked this aid as delivered yet.');
        }

        $request->update(['request_status' => 'FULFILLED']);
    }

    public function withdrawRequest(AidRequest $request): void
    {
        if (! $request->isOpen()) {
            throw new InvalidArgumentException('Only OPEN requests can be withdrawn.');
        }

        $request->update(['request_status' => 'WITHDRAWN']);
    }

    public function removeRequest(AidRequest $request): void
    {
        $request->update(['request_status' => 'REMOVED']);
    }
}
