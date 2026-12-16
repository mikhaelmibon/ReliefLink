<?php

namespace App\Services;

use App\Models\AidRequest;
use App\Models\Commitment;
use Illuminate\Support\Facades\DB;

/**
 * FR12: summary impact reports — requests by status, by category
 * and fulfilment rate, scoped per role.
 */
class ReportService
{
    /**
     * System-wide report for administrators.
     */
    public function systemWide(): array
    {
        return $this->buildReport(null, null);
    }

    /**
     * Requester scope: only their own requests.
     */
    public function forRequester(int $userId): array
    {
        return $this->buildReport($userId, null);
    }

    /**
     * Provider scope: only requests they committed to.
     */
    public function forProvider(int $userId): array
    {
        return $this->buildReport(null, $userId);
    }

    private function buildReport(?int $requesterId, ?int $providerId): array
    {
        $base = AidRequest::query()
            ->when($requesterId, fn ($q) => $q->where('requester_id', $requesterId))
            ->when($providerId, fn ($q) => $q->whereHas('commitments', fn ($c) => $c->where('provider_id', $providerId)));

        $byStatus = (clone $base)
            ->select('request_status', DB::raw('count(*) as total'))
            ->groupBy('request_status')
            ->pluck('total', 'request_status')
            ->toArray();

        // REMOVED requests are excluded from open-needs reporting (FR10/TC08):
        // they appear in the status breakdown for audit, but "open needs"
        // and category/fulfilment figures only count legitimate requests.
        $legitimate = (clone $base)->where('request_status', '<>', 'REMOVED');

        $byCategory = (clone $legitimate)
            ->join('categories', 'aid_requests.category_id', '=', 'categories.category_id')
            ->select('categories.name', DB::raw('count(*) as total'))
            ->groupBy('categories.name')
            ->orderBy('categories.name')
            ->pluck('total', 'name')
            ->toArray();

        $total = (clone $legitimate)->count();
        $fulfilled = (clone $legitimate)->where('request_status', 'FULFILLED')->count();

        return [
            'by_status' => $byStatus,
            'by_category' => $byCategory,
            'total' => $total,
            'fulfilled' => $fulfilled,
            'fulfilment_rate' => $total > 0 ? round($fulfilled / $total * 100, 1) : 0.0,
        ];
    }
}
