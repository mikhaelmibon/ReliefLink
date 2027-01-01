@extends('layouts.app')

@section('title', 'My Requests')

@section('content')
<div class="page-head">
    <div>
        <h1>My Requests</h1>
        <p class="muted page-sub">All aid requests posted by your organisation.</p>
    </div>
    <a href="{{ route('requests.create') }}" class="btn btn-primary" style="margin-top:0;">+ New Request</a>
</div>

<div class="stat-grid">
    <div class="stat-card tone-amber">
        <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg></div>
        <div class="stat-value">{{ $stats['open'] }}</div>
        <div class="stat-label">Open</div>
    </div>
    <div class="stat-card tone-blue">
        <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></div>
        <div class="stat-value">{{ $stats['committed'] }}</div>
        <div class="stat-label">Committed</div>
    </div>
    <div class="stat-card tone-green">
        <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12.5l5 5L20 6.5"/></svg></div>
        <div class="stat-value">{{ $stats['fulfilled'] }}</div>
        <div class="stat-label">Fulfilled</div>
    </div>
    <div class="stat-card tone-slate">
        <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 10h8M8 14h5"/></svg></div>
        <div class="stat-value">{{ $stats['total'] }}</div>
        <div class="stat-label">Total</div>
    </div>
</div>

@if($requests->isEmpty())
    <div class="card">
        <p>You have not posted any aid requests yet.</p>
        <a href="{{ route('requests.create') }}" class="btn btn-primary">Post your first request</a>
    </div>
@else
<div class="card table-wrap">
    <table>
        <thead>
            <tr>
                <th>Title</th>
                <th>Category</th>
                <th>Qty</th>
                <th>Urgency</th>
                <th>Status</th>
                <th>Provider</th>
                <th>Posted</th>
            </tr>
        </thead>
        <tbody>
            @foreach($requests as $request)
            <tr>
                <td><a href="{{ route('requests.show', $request) }}">{{ $request->title }}</a></td>
                <td>{{ ucfirst($request->category->name) }}</td>
                <td>{{ $request->quantity }}</td>
                <td><span class="urgency-pill {{ $request->urgency_level }}">{{ ucfirst($request->urgency_level) }}</span></td>
                <td><span class="badge badge-{{ strtolower($request->request_status) }}">{{ $request->request_status }}</span></td>
                <td>{{ $request->activeCommitment?->provider->organization_name ?? '—' }}</td>
                <td>{{ $request->created_at->format('d M Y') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif
@endsection
