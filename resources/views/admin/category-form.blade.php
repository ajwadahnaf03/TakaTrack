@extends('layouts.app')
@section('title', $category->exists ? 'Edit default category' : 'New default category')

@section('content')
    <div class="page-head">
        <h1>{{ $category->exists ? 'Edit default category' : 'New default category' }}</h1>
    </div>

    <div class="card form">
        <form method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
            @csrf
            @if ($category->exists) @method('PUT') @endif

            <div class="field">
                <label for="name">Name</label>
                <input id="name" name="name" value="{{ old('name', $category->name) }}" required maxlength="60" autofocus>
                @error('name') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label>Type</label>
                <div class="segmented">
                    @foreach (\App\Models\Category::TYPES as $type)
                        <label><input type="radio" name="type" value="{{ $type }}" @checked(old('type', $category->type) === $type)><span>{{ ucfirst($type) }}</span></label>
                    @endforeach
                </div>
                @error('type') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label for="parent_id">Parent category</label>
                <select id="parent_id" name="parent_id">
                    <option value="">None (top-level category)</option>
                    @foreach ($parents as $parent)
                        <option value="{{ $parent->id }}" @selected((string) old('parent_id', $category->parent_id) === (string) $parent->id)>{{ $parent->name }} ({{ $parent->type }})</option>
                    @endforeach
                </select>
                @error('parent_id') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="actions" style="justify-content:flex-start">
                <button type="submit" class="btn">Save</button>
                <a href="{{ route('admin.categories.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
@endsection
