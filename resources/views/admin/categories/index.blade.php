@extends('layouts.app')

@section('title', 'Categories')

@section('content')
<h1>Aid Categories</h1>
<p class="muted">Categories appear in the request form. Deactivating a category hides it from new requests but keeps existing requests valid.</p>

<div class="card">
    <h2>Add category</h2>
    <form method="POST" action="{{ route('admin.categories.store') }}">
        @csrf
        <label for="name">Category name</label>
        <input type="text" id="name" name="name" value="{{ old('name') }}" maxlength="50" required placeholder="e.g. shelter materials">
        @error('name') <span class="field-error">{{ $message }}</span> @enderror
        <button type="submit" class="btn btn-primary">Add category</button>
    </form>
</div>

<div class="card table-wrap">
    <h2>Existing categories</h2>
    <table>
        <thead>
            <tr><th>Name</th><th>Requests using it</th><th>Active</th><th>Save</th></tr>
        </thead>
        <tbody>
            @foreach($categories as $category)
            <tr>
                <form method="POST" action="{{ route('admin.categories.update', $category) }}">
                    @csrf
                    @method('PATCH')
                    <td>
                        <input type="text" name="name" value="{{ $category->name }}" maxlength="50" required style="max-width:220px;">
                    </td>
                    <td>{{ $category->aid_requests_count }}</td>
                    <td>
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" {{ $category->is_active ? 'checked' : '' }}>
                    </td>
                    <td><button type="submit" class="btn btn-primary btn-sm">Save</button></td>
                </form>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
