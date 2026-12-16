<?php

namespace App\Http\Controllers;

use App\Models\AidRequest;
use App\Models\Category;
use Illuminate\Http\Request;

class BrowseController extends Controller
{
    /**
     * FR6: providers browse, search and filter open aid requests
     * by category, urgency level and location text.
     */
    public function index(Request $request)
    {
        $query = AidRequest::with('category', 'requester')
            ->where('request_status', 'OPEN')
            ->latest();

        if ($categoryId = $request->integer('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($urgency = $request->input('urgency_level')) {
            $query->where('urgency_level', $urgency);
        }

        if ($location = trim((string) $request->input('location'))) {
            $query->where('location', 'ilike', '%' . $location . '%');
        }

        $requests = $query->get();

        $stats = [
            'open' => $requests->count(),
            'critical' => $requests->where('urgency_level', 'critical')->count(),
            'my_active' => $request->user()->commitments()->whereIn('commitment_status', ['PENDING', 'IN_TRANSIT'])->count(),
        ];

        return view('browse.index', [
            'requests' => $requests,
            'categories' => Category::active()->orderBy('name')->get(),
            'filters' => $request->only('category_id', 'urgency_level', 'location'),
            'stats' => $stats,
        ]);
    }
}
