<div class="item">
    <span class="with-chip">
        @if ($category->parent_id === null) @include('partials.category-icon', ['category' => $category]) @endif
        <span>{{ $category->name }}</span>
    </span>
    <span class="actions">
        @if ($category->parent_id === null)
            <a href="{{ route('admin.categories.create', ['type' => $category->type, 'parent_id' => $category->id]) }}" class="btn btn-light btn-sm" title="Add subcategory">+ Sub</a>
        @endif
        <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-light btn-sm">Edit</a>
        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="inline"
              data-confirm="Delete “{{ $category->name }}” for every user?" onsubmit="return confirm(this.dataset.confirm)">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
        </form>
    </span>
</div>
