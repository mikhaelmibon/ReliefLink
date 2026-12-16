@extends('layouts.app')

@section('title', 'Edit Request')

@section('content')
<h1>Edit Aid Request</h1>
<p class="muted">Requests can only be edited while they are still OPEN.</p>

<div class="card">
    <form method="POST" action="{{ route('requests.update', $aidRequest) }}">
        @csrf
        @method('PATCH')

        <label for="title">What do you need? (short title)</label>
        <input type="text" id="title" name="title" value="{{ old('title', $aidRequest->title) }}" maxlength="150" required>
        @error('title') <span class="field-error">{{ $message }}</span> @enderror

        <label for="category_id">Category</label>
        <select id="category_id" name="category_id" required>
            @foreach($categories as $category)
                <option value="{{ $category->category_id }}" {{ old('category_id', $aidRequest->category_id) == $category->category_id ? 'selected' : '' }}>
                    {{ ucfirst($category->name) }}
                </option>
            @endforeach
        </select>
        @error('category_id') <span class="field-error">{{ $message }}</span> @enderror

        <label for="quantity">Quantity (items or families)</label>
        <input type="number" id="quantity" name="quantity" value="{{ old('quantity', $aidRequest->quantity) }}" min="1" required>
        @error('quantity') <span class="field-error">{{ $message }}</span> @enderror

        <label for="urgency_level">Urgency level</label>
        <select id="urgency_level" name="urgency_level" required>
            @foreach(['low', 'medium', 'high', 'critical'] as $level)
                <option value="{{ $level }}" {{ old('urgency_level', $aidRequest->urgency_level) === $level ? 'selected' : '' }}>{{ ucfirst($level) }}</option>
            @endforeach
        </select>
        @error('urgency_level') <span class="field-error">{{ $message }}</span> @enderror

        <label for="location">Location / delivery point</label>
        <textarea id="location" name="location" rows="3" required>{{ old('location', $aidRequest->location) }}</textarea>
        @error('location') <span class="field-error">{{ $message }}</span> @enderror

        <button type="submit" class="btn btn-primary">Save changes</button>
        <a href="{{ route('requests.show', $aidRequest) }}" class="btn btn-secondary">Cancel</a>
    </form>
</div>
@endsection
