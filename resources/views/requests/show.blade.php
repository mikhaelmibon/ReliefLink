@extends('layouts.app')

@section('title', 'Request Detail')

@section('content')
@php $commitment = $aidRequest->activeCommitment; @endphp

<h1>{{ $aidRequest->title }}</h1>
<p>
    <span class="badge badge-{{ strtolower($aidRequest->request_status) }}">{{ $aidRequest->request_status }}</span>
    <span class="urgency-pill {{ $aidRequest->urgency_level }}">{{ ucfirst($aidRequest->urgency_level) }} urgency</span>
</p>

{{-- Visual lifecycle timeline --}}
<div class="card">
    <h2>Progress</h2>
    @if($aidRequest->request_status === 'WITHDRAWN')
        <div class="timeline">
            <div class="timeline-step done"><div class="dot">&#10003;</div><div class="step-label">Posted</div><div class="step-time">{{ $aidRequest->created_at->format('d M, H:i') }}</div></div>
            <div class="timeline-step cancelled"><div class="dot">&#10005;</div><div class="step-label">Withdrawn</div><div class="step-time">by requester</div></div>
        </div>
        <p class="timeline-note">This request was withdrawn by the requester.</p>
    @elseif($aidRequest->request_status === 'REMOVED')
        <div class="timeline">
            <div class="timeline-step done"><div class="dot">&#10003;</div><div class="step-label">Posted</div><div class="step-time">{{ $aidRequest->created_at->format('d M, H:i') }}</div></div>
            <div class="timeline-step cancelled"><div class="dot">&#10005;</div><div class="step-label">Removed</div><div class="step-time">by admin</div></div>
        </div>
        <p class="timeline-note">This request was removed by moderation.</p>
    @elseif(!$commitment)
        <div class="timeline">
            <div class="timeline-step current"><div class="dot">1</div><div class="step-label">Open</div><div class="step-time">{{ $aidRequest->created_at->format('d M, H:i') }}</div></div>
            <div class="timeline-step"><div class="dot">2</div><div class="step-label">Committed</div><div class="step-time">waiting for a provider</div></div>
            <div class="timeline-step"><div class="dot">3</div><div class="step-label">In transit</div><div class="step-time">&mdash;</div></div>
            <div class="timeline-step"><div class="dot">4</div><div class="step-label">Delivered</div><div class="step-time">&mdash;</div></div>
            <div class="timeline-step"><div class="dot">5</div><div class="step-label">Fulfilled</div><div class="step-time">&mdash;</div></div>
        </div>
    @else
        @php
            $c = $commitment;
            $isCancelled = $c->commitment_status === 'CANCELLED';
            // how many of the commitment steps are complete
            $completedCount = 1; // committed is always done once a commitment exists
            if ($c->in_transit_at) $completedCount = 2;
            if ($c->delivered_at) $completedCount = 3;
            $isFulfilled = $aidRequest->request_status === 'FULFILLED';
            if ($isFulfilled) $completedCount = 4;
            $steps = [
                ['label' => 'Committed', 'time' => $c->committed_at],
                ['label' => 'In transit', 'time' => $c->in_transit_at],
                ['label' => 'Delivered', 'time' => $c->delivered_at],
                ['label' => 'Fulfilled', 'time' => $isFulfilled ? $aidRequest->updated_at : null],
            ];
        @endphp
        @if($isCancelled)
        <div class="timeline">
            <div class="timeline-step done"><div class="dot">&#10003;</div><div class="step-label">Committed</div><div class="step-time">{{ $c->committed_at?->format('d M, H:i') }}</div></div>
            <div class="timeline-step cancelled"><div class="dot">&#10005;</div><div class="step-label">Cancelled</div><div class="step-time">{{ $c->cancelled_at?->format('d M, H:i') ?? '—' }}</div></div>
        </div>
        <p class="timeline-note">The provider cancelled this commitment. The request is open again for other providers.</p>
        @else
        <div class="timeline">
            @foreach($steps as $i => $step)
                @php
                    $stepNumber = $i + 1;
                    if ($stepNumber <= $completedCount) {
                        $state = 'done';
                    } elseif ($stepNumber === $completedCount + 1) {
                        $state = 'current';
                    } else {
                        $state = '';
                    }
                @endphp
                <div class="timeline-step {{ $state }}">
                    <div class="dot">{{ $state === 'done' ? '✓' : $stepNumber }}</div>
                    <div class="step-label">{{ $step['label'] }}</div>
                    <div class="step-time">{{ $step['time'] ? $step['time']->format('d M, H:i') : '—' }}</div>
                </div>
            @endforeach
        </div>
        <p class="timeline-note">{{ $aidRequest->request_status === "FULFILLED" ? "Fulfilled" : "Being fulfilled" }} by <strong>{{ $c->provider->organization_name }}</strong> ({{ $c->provider->phone_number }}).</p>
        @endif
    @endif
</div>

<div class="card">
    <h2>Request details</h2>
    <dl class="detail-list">
        <dt>Category</dt><dd>{{ ucfirst($aidRequest->category->name) }}</dd>
        <dt>Quantity</dt><dd>{{ $aidRequest->quantity }}</dd>
        <dt>Location</dt><dd>{{ $aidRequest->location }}</dd>
        <dt>Requested by</dt><dd>{{ $aidRequest->requester->organization_name }} ({{ $aidRequest->requester->phone_number }})</dd>
        <dt>Posted</dt><dd>{{ $aidRequest->created_at->format('d M Y, H:i') }}</dd>
        <dt>Last updated</dt><dd>{{ $aidRequest->updated_at->format('d M Y, H:i') }}</dd>
    </dl>
</div>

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
