{{-- <option> list of categories, grouped by type. Usage: ['categories' => Category::treeFor($user), 'selected' => $id] --}}
@foreach ($categories as $type => $parents)
    <optgroup label="{{ ucfirst($type) }}" data-type="{{ $type }}">
        @foreach ($parents as $parent)
            <option value="{{ $parent->id }}" @selected((string) $selected === (string) $parent->id)>{{ $parent->name }}</option>
            @foreach ($parent->children as $child)
                <option value="{{ $child->id }}" @selected((string) $selected === (string) $child->id)>&nbsp;&nbsp;&nbsp;{{ $parent->name }} › {{ $child->name }}</option>
            @endforeach
        @endforeach
    </optgroup>
@endforeach
