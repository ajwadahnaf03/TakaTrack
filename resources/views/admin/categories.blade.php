@extends('layouts.app')
@section('title', 'Default categories')

@section('content')
    <div class="page-head">
        <h1>Admin</h1>
        <a href="{{ route('admin.categories.create') }}" class="btn">+ New default category</a>
    </div>
    @include('admin.tabs')

    <p class="muted">Every user sees these categories. A new name shows up for everyone, and a category that somebody uses cannot be deleted.</p>

    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(320px, 1fr))">
        @foreach ($lists as $type => $list)
            <div class="card">
                <h2 class="{{ $type }}">{{ ucfirst($type) }} categories</h2>
                <ul class="tree">
                    @forelse ($list as $category)
                        <li>
                            @include('admin.category-item', ['category' => $category])
                            @if ($category->children->isNotEmpty())
                                <ul>
                                    @foreach ($category->children as $child)
                                        <li>@include('admin.category-item', ['category' => $child])</li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @empty
                        <li class="muted">No default {{ $type }} categories.</li>
                    @endforelse
                </ul>
            </div>
        @endforeach
    </div>
@endsection
