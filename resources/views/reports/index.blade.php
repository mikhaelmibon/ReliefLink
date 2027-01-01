@extends('layouts.app')

@section('title', 'Impact Reports')

@section('content')
<h1>Impact Report</h1>
<p class="muted">{{ $scope }} — generated from live records.</p>

<div class="card">
    <h2>Fulfilment rate</h2>
    <div class="rate-figure">
        <span class="rate-number">{{ $report['fulfilment_rate'] }}%</span>
        <span class="rate-caption">{{ $report['fulfilled'] }} of {{ $report['total'] }} legitimate requests fulfilled</span>
    </div>
    <div class="rate-track">
        <div class="rate-fill" style="width: {{ min($report['fulfilment_rate'], 100) }}%"></div>
    </div>
</div>

<div class="card">
    <h2>Requests by status</h2>
    @php
        $statusMax = max(array_merge($report['by_status'], [1]));
        $statusTones = [
            'OPEN' => 'tone-open',
            'COMMITTED' => 'tone-committed',
            'FULFILLED' => 'tone-fulfilled',
            'WITHDRAWN' => 'tone-muted',
            'REMOVED' => 'tone-removed',
        ];
    @endphp
    @forelse($report['by_status'] as $status => $total)
    <div class="bar-row">
        <span class="bar-label"><span class="badge badge-{{ strtolower($status) }}">{{ $status }}</span></span>
        <div class="bar-track">
            <div class="bar-fill {{ $statusTones[$status] ?? 'tone-muted' }}" style="width: {{ round($total / $statusMax * 100) }}%"></div>
        </div>
        <span class="bar-count">{{ $total }}</span>
    </div>
    @empty
    <p class="muted">No requests recorded yet.</p>
    @endforelse
</div>

<div class="card">
    <h2>Requests by category</h2>
    <p class="muted">Excludes requests removed by moderation.</p>
    @php $catMax = max(array_merge($report['by_category'], [1])); @endphp
    @forelse($report['by_category'] as $name => $total)
    <div class="bar-row">
        <span class="bar-label">{{ ucfirst($name) }}</span>
        <div class="bar-track">
            <div class="bar-fill" style="width: {{ round($total / $catMax * 100) }}%"></div>
        </div>
        <span class="bar-count">{{ $total }}</span>
    </div>
    @empty
    <p class="muted">No requests recorded yet.</p>
    @endforelse
</div>
@endsection
