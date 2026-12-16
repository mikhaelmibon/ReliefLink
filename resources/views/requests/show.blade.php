@extends('layouts.app')

@section('title', 'Request Detail')

@section('content')
<h1>{{ $aidRequest->title }}</h1>
<p>
    <span class="badge badge-{{ strtolower($aidRequest->request_status) }}">{{ $aidRequest->request_status }}</span>
    <span class="urgency-{{ $aidRequest->urgency_level }}">{{ ucfirst($aidRequest->urgency_level) }} urgency</span>
</p>

<div class="card">
    <h2>Request details</h2>
    <table>
        <tr><th style="width:35%">Category</th><td>{{ ucfirst($aidRequest->category->name) }}</td></tr>
        <tr><th>Quantity</th><td>{{ $aidRequest->quantity }}</td></tr>
        <tr><th>Location</th><td>{{ $aidRequest->location }}</td></tr>
        <tr><th>Requested by</th><td>{{ $aidRequest->requester->organization_name }} ({{ $aidRequest->requester->phone_number }})</td></tr>
        <tr><th>Posted</th><td>{{ $aidRequest->created_at->format('d M Y, H:i') }}</td></tr>
        <tr><th>Last updated</th><td>{{ $aidRequest->updated_at->format('d M Y, H:i') }}</td></tr>
    </table>
</div>

@php $commitment = $aidRequest->activeCommitment; @endphp

@if($commitment)
<div class="card">
    <h2>Fulfilment status</h2>
    <table>
        <tr><th style="width:35%">Provider</th><td>{{ $commitment->provider->organization_name }} ({{ $commitment->provider->phone_number }})</td></tr>
        <tr><th>Status</th><td><span class="badge badge-{{ strtolower($commitment->commitment_status) }}">{{ str_replace('_', ' ', $commitment->commitment_status) }}</span></td></tr>
        <tr><th>Committed at</th><td>{{ $commitment->committed_at?->format('d M Y, H:i') ?? '—' }}</td></tr>
        <tr><th>In transit at</th><td>{{ $commitment->in_transit_at?->format('d M Y, H:i') ?? '—' }}</td></tr>
        <tr><th>Delivered at</th><td>{{ $commitment->delivered_at?->format('d M Y, H:i') ?? '—' }}</td></tr>
    </table>
</div>
@endif

{{-- Role-dependent actions --}}
@auth
<div class="card">
    <h2>Actions</h2>
    <div class="actions">
        @if(auth()->user()->isRequester() && $aidRequest->requester_id === auth()->user()->user_id)
            @if($aidRequest->isOpen())
                <a href="{{ route('requests.edit', $aidRequest) }}" class="btn btn-secondary btn-sm">Edit</a>
                <form method="POST" action="{{ route('requests.withdraw', $aidRequest) }}" class="inline-form"
                      onsubmit="return confirm('Withdraw this request? It will no longer be visible to providers.')">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-danger btn-sm">Withdraw request</button>
                </form>
            @elseif($aidRequest->request_status === 'COMMITTED' && $commitment?->commitment_status === 'DELIVERED')
                <form method="POST" action="{{ route('requests.received', $aidRequest) }}" class="inline-form"
                      onsubmit="return confirm('Confirm that the aid has arrived? This closes the request as FULFILLED.')">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-success btn-sm">Mark as received</button>
                </form>
            @else
                <p class="muted" style="margin:0;">No actions available in the current state.</p>
            @endif
        @elseif(auth()->user()->isProvider())
            @if($aidRequest->isOpen())
                @if(auth()->user()->isVerified())
                    <form method="POST" action="{{ route('commitments.store', $aidRequest) }}" class="inline-form"
                          onsubmit="return confirm('Commit to fulfilling this request? The requester will be counting on you.')">
                        @csrf
                        <button type="submit" class="btn btn-primary btn-sm">Commit to fulfil</button>
                    </form>
                @else
                    <p class="muted" style="margin:0;">Your provider account is pending verification — you cannot commit to requests yet.</p>
                @endif
            @else
                <p class="muted" style="margin:0;">This request is no longer open.</p>
            @endif
        @elseif(auth()->user()->isAdmin())
            @if($aidRequest->request_status !== 'REMOVED')
                <form method="POST" action="{{ route('admin.requests.remove', $aidRequest) }}" class="inline-form"
                      onsubmit="return confirm('Remove this request? It will disappear from browsing and open-needs reports.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm">Remove (moderation)</button>
                </form>
            @else
                <p class="muted" style="margin:0;">This request has been removed by moderation.</p>
            @endif
        @endif
    </div>
</div>
@endauth

<p><a href="{{ url()->previous() }}" class="muted">&larr; Back</a></p>
@endsection
