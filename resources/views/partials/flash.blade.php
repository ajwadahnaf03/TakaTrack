@if (session('success'))
    <div class="alert alert-success" role="status">{{ session('success') }}</div>
@endif

{{-- Errors not tied to a form field (e.g. "cannot delete") --}}
@foreach (['category', 'account', 'transaction'] as $key)
    @error($key)
        <div class="alert alert-error" role="alert">{{ $message }}</div>
    @enderror
@endforeach
