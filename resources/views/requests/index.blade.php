@extends('layouts.app')

@section('title', 'My Requests')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
    <h1>My Requests</h1>
    <a href="{{ route('requests.create') }}" class="btn btn-primary" style="margin-top:0;">+ New Request</a>
</div>
<p class="muted">All aid requests posted by your organisation.</p>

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
                <td>{{ $request->category->name }}</td>
                <td>{{ $request->quantity }}</td>
                <td class="urgency-{{ $request->urgency_level }}">{{ ucfirst($request->urgency_level) }}</td>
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
