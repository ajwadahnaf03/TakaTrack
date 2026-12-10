@extends('layouts.guest')
@section('title', 'Log in')

@section('content')
    <h2>Log in</h2>
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <div class="field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
            @error('email') <div class="error">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" required autocomplete="current-password">
            @error('password') <div class="error">{{ $message }}</div> @enderror
        </div>
        <div class="field check">
            <input id="remember" type="checkbox" name="remember" value="1">
            <label for="remember" style="margin:0;font-weight:400">Remember me</label>
        </div>
        <button type="submit" class="btn" style="width:100%">Log in</button>
    </form>
    <p class="muted" style="text-align:center;margin-bottom:0">New here? <a href="{{ route('register') }}">Create an account</a></p>
@endsection
