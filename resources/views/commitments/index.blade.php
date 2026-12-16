@extends('layouts.app')

@section('title', 'My Commitments')

@section('content')
<h1>My Commitments</h1>
<p class="muted">Update each commitment as the aid moves. Every update is timestamped.</p>

@if($commitments->isEmpty())
    <div class="card">
        <p>You have no commitments yet.</p>
        <a href="{{ route('browse.index') }}" class="btn btn-primary">Browse open requests</a>
    </div>
@else
<div class="card table-wrap">
    <table>
        <thead>
            <tr>
                <th>Request</th>
                <th>Requester</th>
                <th>Status</th>
                <th>Committed</th>
                <th>In transit</th>
                <th>Delivered</th>
                <th>Update</th>
            </tr>
        </thead>
        <tbody>
            @foreach($commitments as $commitment)
            <tr>
                <td><a href="{{ route('requests.show', $commitment->aidRequest) }}">{{ $commitment->aidRequest->title }}</a></td>
                <td>{{ $commitment->aidRequest->requester->organization_name }}</td>
                <td><span class="badge badge-{{ strtolower($commitment->commitment_status) }}">{{ str_replace('_', ' ', $commitment->commitment_status) }}</span></td>
                <td>{{ $commitment->committed_at?->format('d M H:i') ?? '—' }}</td>
                <td>{{ $commitment->in_transit_at?->format('d M H:i') ?? '—' }}</td>
                <td>{{ $commitment->delivered_at?->format('d M H:i') ?? '—' }}</td>
                <td>
                    <div class="actions">
                        @if(in_array($commitment->commitment_status, ['PENDING', 'IN_TRANSIT']))
                            @php
                                $next = $commitment->commitment_status === 'PENDING' ? 'IN_TRANSIT' : 'DELIVERED';
                                $label = $next === 'IN_TRANSIT' ? 'Mark in transit' : 'Mark delivered';
                            @endphp
                            <form method="POST" action="{{ route('commitments.update', $commitment) }}" class="inline-form">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="{{ $next }}">
                                <button type="submit" class="btn btn-primary btn-sm">{{ $label }}</button>
                            </form>
                            <form method="POST" action="{{ route('commitments.update', $commitment) }}" class="inline-form"
                                  onsubmit="return confirm('Cancel this commitment? The request will return to OPEN for other providers.')">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="CANCELLED">
                                <button type="submit" class="btn btn-danger btn-sm">Cancel</button>
                            </form>
                        @else
                            <span class="muted">Closed</span>
                        @endif
                    </div>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif
@endsection
