<div class="item">
    <span class="with-chip">
        @if ($category->parent_id === null) @include('partials.category-icon', ['category' => $category]) @endif
        <span>{{ $category->name }} @if ($category->isDefault()) <span class="badge">Default</span> @endif</span>
    </span>
    <span class="actions">
        @if ($category->parent_id === null)
            <a href="{{ route('categories.create', ['type' => $category->type, 'parent_id' => $category->id]) }}" class="btn btn-light btn-sm" title="Add subcategory">+ Sub</a>
        @endif
        @can('update', $category)
            <a href="{{ route('categories.edit', $category) }}" class="btn btn-light btn-sm">Edit</a>
            <form method="POST" action="{{ route('categories.destroy', $category) }}" class="inline"
                  onsubmit="return confirm('Delete “{{ $category->name }}”{{ $category->parent_id ? '' : ' and its subcategories' }}?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
            </form>
        @endcan
    </span>
</div>
