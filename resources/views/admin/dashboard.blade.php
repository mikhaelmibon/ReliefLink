@extends('layouts.app')

@section('title', 'Admin Dashboard')

@section('content')
<div class="page-head">
    <div>
        <h1>Administrator Dashboard</h1>
        <p class="muted page-sub">Verification, moderation and oversight of the platform.</p>
    </div>
    <a href="{{ route('reports.index') }}" class="btn btn-secondary" style="margin-top:0;">Impact reports</a>
</div>

<div class="stat-grid">
    <div class="stat-card tone-red">
        <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l9.5 16.5H2.5L12 3z"/><path d="M12 10v4M12 17.5v.5"/></svg></div>
        <div class="stat-value">{{ $stats['pending_providers'] }}</div>
        <div class="stat-label">Pending verification</div>
    </div>
    <div class="stat-card tone-amber">
        <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg></div>
        <div class="stat-value">{{ $stats['open'] }}</div>
        <div class="stat-label">Open requests</div>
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
</div>

<div class="card table-wrap">
    <h2>Provider verification queue</h2>
    @if($pendingProviders->isEmpty())
        <p class="muted">No provider accounts waiting for verification.</p>
    @else
    <table>
        <thead>
            <tr><th>Organisation</th><th>Email</th><th>Phone</th><th>Document</th><th>Registered</th><th>Action</th></tr>
        </thead>
        <tbody>
            @foreach($pendingProviders as $provider)
            <tr>
                <td>{{ $provider->organization_name }}</td>
                <td>{{ $provider->email }}</td>
                <td>{{ $provider->phone_number }}</td>
                <td>
                    @if($provider->verification_document)
                        <a href="{{ route('admin.providers.document', $provider) }}" target="_blank" rel="noopener">View document</a>
                    @else
                        <span class="muted">None</span>
                    @endif
                </td>
                <td>{{ $provider->created_at->format('d M Y') }}</td>
                <td>
                    <div class="actions">
                        <form method="POST" action="{{ route('admin.providers.update', $provider) }}" class="inline-form">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="account_status" value="VERIFIED">
                            <button type="submit" class="btn btn-success btn-sm">Approve</button>
                        </form>
                        <form method="POST" action="{{ route('admin.providers.update', $provider) }}" class="inline-form"
                              onsubmit="return confirm('Reject (suspend) this provider account?')">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="account_status" value="SUSPENDED">
                            <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                        </form>
                    </div>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif
</div>

<div class="card table-wrap">
    <h2>All provider accounts</h2>
    <table>
        <thead>
            <tr><th>Organisation</th><th>Status</th><th>Action</th></tr>
        </thead>
        <tbody>
            @foreach($allProviders as $provider)
            <tr>
                <td>{{ $provider->organization_name }}</td>
                <td><span class="badge badge-{{ strtolower($provider->account_status) }}">{{ $provider->account_status }}</span></td>
                <td>
                    <div class="actions">
                        @if($provider->account_status !== 'VERIFIED')
                        <form method="POST" action="{{ route('admin.providers.update', $provider) }}" class="inline-form">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="account_status" value="VERIFIED">
                            <button type="submit" class="btn btn-success btn-sm">Verify</button>
                        </form>
                        @endif
                        @if($provider->account_status !== 'SUSPENDED')
                        <form method="POST" action="{{ route('admin.providers.update', $provider) }}" class="inline-form"
                              onsubmit="return confirm('Suspend this provider? They will no longer be able to commit.')">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="account_status" value="SUSPENDED">
                            <button type="submit" class="btn btn-danger btn-sm">Suspend</button>
                        </form>
                        @endif
                    </div>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="card table-wrap">
    <h2>Request moderation</h2>
    <p class="muted">Removed requests disappear from browsing and open-needs reports.</p>
    <table>
        <thead>
            <tr><th>Title</th><th>Requester</th><th>Category</th><th>Status</th><th>Posted</th><th>Action</th></tr>
        </thead>
        <tbody>
            @foreach($requests as $request)
            <tr>
                <td><a href="{{ route('requests.show', $request) }}">{{ $request->title }}</a></td>
                <td>{{ $request->requester->organization_name }}</td>
                <td>{{ ucfirst($request->category->name) }}</td>
                <td><span class="badge badge-{{ strtolower($request->request_status) }}">{{ $request->request_status }}</span></td>
                <td>{{ $request->created_at->format('d M Y') }}</td>
                <td>
                    <form method="POST" action="{{ route('admin.requests.remove', $request) }}" class="inline-form"
                          onsubmit="return confirm('Remove this request as fraudulent or duplicate?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

<p><a href="{{ route('reports.index') }}" class="btn btn-secondary">View impact reports</a></p>
@endsection
