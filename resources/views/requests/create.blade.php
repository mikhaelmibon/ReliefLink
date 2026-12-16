@extends('layouts.app')

@section('title', 'New Request')

@section('content')
<h1>New Aid Request</h1>
<p class="muted">Describe what you need precisely — accurate requests are matched faster and reduce unwanted donations.</p>

<div class="card">
    <form method="POST" action="{{ route('requests.store') }}">
        @csrf

        <label for="title">What do you need? (short title)</label>
        <input type="text" id="title" name="title" value="{{ old('title') }}" maxlength="150" required autofocus
               placeholder="e.g. Drinking water for 20 families">
        @error('title') <span class="field-error">{{ $message }}</span> @enderror

        <label for="category_id">Category</label>
        <select id="category_id" name="category_id" required>
            <option value="">— Select a category —</option>
            @foreach($categories as $category)
                <option value="{{ $category->category_id }}" {{ old('category_id') == $category->category_id ? 'selected' : '' }}>
                    {{ ucfirst($category->name) }}
                </option>
            @endforeach
        </select>
        @error('category_id') <span class="field-error">{{ $message }}</span> @enderror

        <label for="quantity">Quantity (items or families)</label>
        <input type="number" id="quantity" name="quantity" value="{{ old('quantity') }}" min="1" required>
        @error('quantity') <span class="field-error">{{ $message }}</span> @enderror

        <label for="urgency_level">Urgency level</label>
        <select id="urgency_level" name="urgency_level" required>
            @foreach(['low', 'medium', 'high', 'critical'] as $level)
                <option value="{{ $level }}" {{ old('urgency_level', 'medium') === $level ? 'selected' : '' }}>{{ ucfirst($level) }}</option>
            @endforeach
        </select>
        @error('urgency_level') <span class="field-error">{{ $message }}</span> @enderror

        <label for="location">Location / delivery point</label>
        <textarea id="location" name="location" rows="3" required
                  placeholder="e.g. Dewan Orang Ramai Kampung Pasir Mas, Kelantan — ask for the relief coordinator">{{ old('location') }}</textarea>
        @error('location') <span class="field-error">{{ $message }}</span> @enderror

        <button type="submit" class="btn btn-primary">Post request</button>
        <a href="{{ route('requests.index') }}" class="btn btn-secondary">Cancel</a>
    </form>
</div>
@endsection
