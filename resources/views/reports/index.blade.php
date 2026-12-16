@extends('layouts.app')

@section('title', 'Impact Reports')

@section('content')
<h1>Impact Report</h1>
<p class="muted">{{ $scope }} — generated from live records.</p>

<div class="card">
    <h2>Summary</h2>
    <table>
        <tr><th style="width:45%">Total legitimate requests</th><td>{{ $report['total'] }}</td></tr>
        <tr><th>Fulfilled</th><td>{{ $report['fulfilled'] }}</td></tr>
        <tr><th>Fulfilment rate</th><td><strong>{{ $report['fulfilment_rate'] }}%</strong></td></tr>
    </table>
</div>

<div class="card table-wrap">
    <h2>Requests by status</h2>
    <table>
        <thead><tr><th>Status</th><th>Count</th></tr></thead>
        <tbody>
            @forelse($report['by_status'] as $status => $total)
            <tr>
                <td><span class="badge badge-{{ strtolower($status) }}">{{ $status }}</span></td>
                <td>{{ $total }}</td>
            </tr>
            @empty
            <tr><td colspan="2" class="muted">No requests recorded yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="card table-wrap">
    <h2>Requests by category</h2>
    <p class="muted">Excludes requests removed by moderation.</p>
    <table>
        <thead><tr><th>Category</th><th>Count</th></tr></thead>
        <tbody>
            @forelse($report['by_category'] as $name => $total)
            <tr>
                <td>{{ ucfirst($name) }}</td>
                <td>{{ $total }}</td>
            </tr>
            @empty
            <tr><td colspan="2" class="muted">No requests recorded yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
