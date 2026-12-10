@extends('layouts.app')
@section('title', $category->exists ? 'Edit category' : 'New category')

@section('content')
    <div class="page-head">
        <h1>{{ $category->exists ? 'Edit category' : 'New category' }}</h1>
    </div>

    <div class="card form">
        <form method="POST" action="{{ $category->exists ? route('categories.update', $category) : route('categories.store') }}">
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
                    @foreach ($parents->groupBy('type') as $type => $options)
                        <optgroup label="{{ ucfirst($type) }}">
                            @foreach ($options as $parent)
                                <option value="{{ $parent->id }}" data-type="{{ $parent->type }}" @selected((string) old('parent_id', $category->parent_id) === (string) $parent->id)>{{ $parent->name }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <div class="hint">Pick a parent to make this a subcategory, for example Food › Snacks.</div>
                @error('parent_id') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="actions" style="justify-content:flex-start">
                <button type="submit" class="btn">Save</button>
                <a href="{{ route('categories.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script>
    // Keep the type in step with the chosen parent.
    document.getElementById('parent_id').addEventListener('change', function () {
        const type = this.selectedOptions[0].dataset.type;
        if (type) document.querySelector('input[name=type][value=' + type + ']').checked = true;
    });
</script>
@endpush
