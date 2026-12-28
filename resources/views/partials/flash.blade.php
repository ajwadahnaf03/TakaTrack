@if (session('success'))
    <div class="alert alert-success" role="status">{{ session('success') }}</div>
@endif

@if (session('warning'))
    <div class="alert alert-warning" role="alert">{{ session('warning') }}</div>
@endif

{{-- Errors not tied to a form field (e.g. "cannot delete") --}}
@foreach (['category', 'account', 'transaction', 'bill', 'group', 'user'] as $key)
    @error($key)
        <div class="alert alert-error" role="alert">{{ $message }}</div>
    @enderror
@endforeach
