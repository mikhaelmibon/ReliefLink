@extends('layouts.app')

@section('title', 'Browse Requests')

@section('content')
<div class="page-head">
    <div>
        <h1>Open Aid Requests</h1>
        <p class="muted page-sub">Requests posted by affected communities, newest first.</p>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card tone-amber">
        <div class="stat-value">{{ $stats['open'] }}</div>
        <div class="stat-label">Open requests</div>
    </div>
    <div class="stat-card tone-red">
        <div class="stat-value">{{ $stats['critical'] }}</div>
        <div class="stat-label">Critical urgency</div>
    </div>
    <div class="stat-card tone-blue">
        <div class="stat-value">{{ $stats['my_active'] }}</div>
        <div class="stat-label">My active commitments</div>
    </div>
</div>

<form method="GET" action="{{ route('browse.index') }}" class="filter-bar">
    <div class="filter-field">
        <label for="category_id">Category</label>
        <select id="category_id" name="category_id">
            <option value="">All</option>
            @foreach($categories as $category)
                <option value="{{ $category->category_id }}" {{ ($filters['category_id'] ?? '') == $category->category_id ? 'selected' : '' }}>
                    {{ ucfirst($category->name) }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="filter-field">
        <label for="urgency_level">Urgency</label>
        <select id="urgency_level" name="urgency_level">
            <option value="">All</option>
            @foreach(['low', 'medium', 'high', 'critical'] as $level)
                <option value="{{ $level }}" {{ ($filters['urgency_level'] ?? '') === $level ? 'selected' : '' }}>{{ ucfirst($level) }}</option>
            @endforeach
        </select>
    </div>
    <div class="filter-field">
        <label for="location">Location contains</label>
        <input type="text" id="location" name="location" value="{{ $filters['location'] ?? '' }}" placeholder="e.g. Kelantan">
    </div>
    <button type="submit" class="btn btn-primary">Filter</button>
    <a href="{{ route('browse.index') }}" class="btn btn-secondary">Reset</a>
</form>

@if($requests->isEmpty())
    <div class="card"><p>No open requests match your filters right now.</p></div>
@else
<div class="card table-wrap">
    <table>
        <thead>
            <tr>
                <th>Title</th>
                <th>Category</th>
                <th>Qty</th>
                <th>Urgency</th>
                <th>Location</th>
                <th>Posted</th>
            </tr>
        </thead>
        <tbody>
            @foreach($requests as $request)
            <tr>
                <td><a href="{{ route('requests.show', $request) }}">{{ $request->title }}</a></td>
                <td>{{ ucfirst($request->category->name) }}</td>
                <td>{{ $request->quantity }}</td>
                <td class="urgency-{{ $request->urgency_level }}">{{ ucfirst($request->urgency_level) }}</td>
                <td>{{ Str::limit($request->location, 60) }}</td>
                <td>{{ $request->created_at->format('d M Y') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif
@endsection
