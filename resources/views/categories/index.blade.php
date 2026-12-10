@extends('layouts.app')
@section('title', 'Categories')

@section('content')
    <div class="page-head">
        <h1>Categories</h1>
        <a href="{{ route('categories.create') }}" class="btn">+ New category</a>
    </div>

    <p class="muted">Categories marked <span class="badge">Default</span> are shared by everyone and can't be edited here. You can still add your own subcategories under them.</p>

    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));">
        @foreach (['expense' => $expense, 'income' => $income] as $type => $list)
            <div class="card">
                <h2 class="{{ $type }}">{{ ucfirst($type) }} categories</h2>
                <ul class="tree">
                    @forelse ($list as $category)
                        <li>
                            @include('categories.partials.item', ['category' => $category])
                            @if ($category->children->isNotEmpty())
                                <ul>
                                    @foreach ($category->children as $child)
                                        <li>@include('categories.partials.item', ['category' => $child])</li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @empty
                        <li class="muted">No {{ $type }} categories yet.</li>
                    @endforelse
                </ul>
                <p style="margin-bottom:0"><a href="{{ route('categories.create', ['type' => $type]) }}">+ Add {{ $type }} category</a></p>
            </div>
        @endforeach
    </div>
@endsection
