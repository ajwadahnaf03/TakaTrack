@if (session('success'))
    <div class="alert alert-success" role="status">@include('partials.icon', ['name' => 'check'])<div>{{ session('success') }}</div></div>
@endif

@if (session('warning'))
    <div class="alert alert-warning" role="alert">@include('partials.icon', ['name' => 'warning'])<div>{{ session('warning') }}</div></div>
@endif

{{-- Errors not tied to a form field (e.g. "cannot delete") --}}
@foreach (['category', 'account', 'transaction', 'bill', 'group', 'user'] as $key)
    @error($key)
        <div class="alert alert-error" role="alert">@include('partials.icon', ['name' => 'warning'])<div>{{ $message }}</div></div>
    @enderror
@endforeach
